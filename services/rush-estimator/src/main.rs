
use std::io::{Read, Write};
use std::net::TcpListener;
use std::time::{SystemTime, UNIX_EPOCH};

#[derive(Debug, Clone)]
struct DivisionProgress {
    division: String,
    status: String,
    progress: i64,
    updated_at_unix: i64,
}

#[derive(Debug, PartialEq)]
struct Estimate {
    bottleneck: String,
    bottleneck_status: String,
    estimated_days: i64,
    stale_data: bool,
}

// Estimasi dari divisi paling lambat. Satu hari kerja dianggap menaikkan
// progres sekitar 25 poin, angka kasar dari ritme produksi Mertani.
// Ini bahan keputusan manusia, bukan janji tanggal ke klien.
fn estimate(rows: &[DivisionProgress], now_unix: i64) -> Option<Estimate> {
    let slowest = rows.iter().min_by_key(|r| r.progress)?;
    let remaining = 100 - slowest.progress.clamp(0, 100);
    let days = if remaining == 0 { 0 } else { ((remaining + 24) / 25).max(1) };
    // Progres lebih tua dari sehari membuat estimasi tidak layak ke klien.
    let stale = rows.iter().any(|r| now_unix - r.updated_at_unix > 86_400);
    Some(Estimate {
        bottleneck: slowest.division.clone(),
        bottleneck_status: slowest.status.clone(),
        estimated_days: days,
        stale_data: stale,
    })
}

// Parser kecil untuk payload tetap dari Laravel. Formatnya kita yang
// menentukan, jadi tidak perlu crate JSON hanya untuk empat field ini.
fn parse_divisions(body: &str) -> Vec<DivisionProgress> {
    let mut rows = Vec::new();
    for chunk in body.split('{').skip(1) {
        let text = |key: &str| -> String {
            chunk
                .split(&format!("\"{key}\""))
                .nth(1)
                .and_then(|rest| rest.split('"').nth(1))
                .unwrap_or("")
                .to_string()
        };
        let number = |key: &str| -> i64 {
            chunk
                .split(&format!("\"{key}\""))
                .nth(1)
                .and_then(|rest| rest.split(':').nth(1))
                .map(|rest| {
                    rest.trim_start()
                        .chars()
                        .take_while(|c| c.is_ascii_digit() || *c == '-')
                        .collect::<String>()
                })
                .and_then(|digits| digits.parse().ok())
                .unwrap_or(0)
        };
        let division = text("division");
        if division.is_empty() {
            continue;
        }
        rows.push(DivisionProgress {
            division,
            status: text("status"),
            progress: number("progress"),
            updated_at_unix: number("updated_at_unix"),
        });
    }
    rows
}

fn json_escape(value: &str) -> String {
    value.replace('\\', "\\\\").replace('"', "\\\"")
}

fn handle(request: &str) -> (u16, String) {
    let first_line = request.lines().next().unwrap_or("");
    if first_line.starts_with("GET /health") {
        return (200, "{\"ok\":true}".to_string());
    }
    if !first_line.starts_with("POST /estimate") {
        return (404, "{\"error\":\"not found\"}".to_string());
    }
    let body = request.split("\r\n\r\n").nth(1).unwrap_or("");
    let rows = parse_divisions(body);
    let now = SystemTime::now()
        .duration_since(UNIX_EPOCH)
        .map(|d| d.as_secs() as i64)
        .unwrap_or(0);
    match estimate(&rows, now) {
        Some(e) => (
            200,
            format!(
                "{{\"bottleneck\":\"{}\",\"bottleneck_status\":\"{}\",\"estimated_days\":{},\"stale_data\":{},\"note\":\"{}\"}}",
                json_escape(&e.bottleneck),
                json_escape(&e.bottleneck_status),
                e.estimated_days,
                e.stale_data,
                if e.stale_data {
                    "Estimasi dari data lama, minta update progres sebelum dipakai ke klien."
                } else {
                    "Estimasi dari progres terakhir."
                }
            ),
        ),
        None => (400, "{\"error\":\"divisions kosong\"}".to_string()),
    }
}

fn main() {
    let port = std::env::var("RUSH_ESTIMATOR_PORT").unwrap_or_else(|_| "8787".to_string());
    let listener = TcpListener::bind(format!("127.0.0.1:{port}")).expect("bind rush-estimator");
    println!("rush-estimator listening on 127.0.0.1:{port}");
    for stream in listener.incoming() {
        let Ok(mut stream) = stream else { continue };
        let mut buffer = [0u8; 8192];
        let Ok(read) = stream.read(&mut buffer) else { continue };
        let request = String::from_utf8_lossy(&buffer[..read]);
        let (status, body) = handle(&request);
        let reason = if status == 200 { "OK" } else { "Error" };
        let response = format!(
            "HTTP/1.1 {status} {reason}\r\nContent-Type: application/json\r\nContent-Length: {}\r\nConnection: close\r\n\r\n{body}",
            body.len()
        );
        let _ = stream.write_all(response.as_bytes());
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn row(division: &str, progress: i64, updated: i64) -> DivisionProgress {
        DivisionProgress {
            division: division.into(),
            status: "Berjalan".into(),
            progress,
            updated_at_unix: updated,
        }
    }

    #[test]
    fn bottleneck_is_slowest_division() {
        let rows = vec![row("firmware", 80, 1_000), row("produksi", 40, 1_000)];
        let e = estimate(&rows, 2_000).unwrap();
        assert_eq!(e.bottleneck, "produksi");
        assert_eq!(e.estimated_days, 3);
        assert!(!e.stale_data);
    }

    #[test]
    fn old_progress_is_marked_stale() {
        let rows = vec![row("firmware", 100, 0), row("produksi", 90, 0)];
        assert!(estimate(&rows, 200_000).unwrap().stale_data);
    }

    #[test]
    fn finished_work_needs_no_days() {
        let rows = vec![row("firmware", 100, 5), row("produksi", 100, 5)];
        assert_eq!(estimate(&rows, 6).unwrap().estimated_days, 0);
    }

    #[test]
    fn parses_laravel_payload() {
        let body = r#"{"divisions":[{"division":"firmware","status":"Berjalan","progress":70,"updated_at_unix":123},{"division":"produksi","status":"Menunggu Komponen","progress":30,"updated_at_unix":124}]}"#;
        let rows = parse_divisions(body);
        assert_eq!(rows.len(), 2);
        assert_eq!(rows[1].status, "Menunggu Komponen");
        assert_eq!(rows[0].progress, 70);
    }
}
