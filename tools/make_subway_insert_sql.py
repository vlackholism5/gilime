# tools/make_subway_insert_sql.py
# Build multi-row INSERT SQL for Aiven MySQL (Workbench execution)
# Input:  data/public/subway_station_geo_master.db.csv  (NO header)
# Output: tools/out/subway_station_geo_master.insert.sql
#
# Strategy:
# - chunked INSERT (default 50 rows) to avoid max packet / editor limits
# - uses UTC-safe plain SQL, no LOCAL INFILE required

import argparse
import os
import pandas as pd

def sql_escape(s: str) -> str:
    # minimal MySQL string escape
    return s.replace("\\", "\\\\").replace("'", "''")

def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--db_csv", default="data/public/subway_station_geo_master.db.csv")
    ap.add_argument("--out_sql", default="tools/out/subway_station_geo_master.insert.sql")
    ap.add_argument("--chunk", type=int, default=50)
    ap.add_argument("--table", default="seoul_subway_station_geo_master")
    ap.add_argument("--src_file", default="subway_raw_YYYYMMDD.csv")
    ap.add_argument("--truncate", action="store_true", help="prepend TRUNCATE TABLE")
    args = ap.parse_args()

    os.makedirs(os.path.dirname(args.out_sql), exist_ok=True)

    # db.csv has no header; fixed order:
    # line_no, ext_station_code, station_name_kr, lat, lng, station_opened_date, as_of_date, src_file
    cols = [
        "line_no", "ext_station_code", "station_name_kr",
        "lat", "lng", "station_opened_date", "as_of_date", "src_file"
    ]
    df = pd.read_csv(args.db_csv, header=None, names=cols, encoding="utf-8")

    # If src_file column is empty, override with arg
    df["src_file"] = df["src_file"].fillna("").astype(str).str.strip()
    df.loc[df["src_file"] == "", "src_file"] = args.src_file

    # Ensure types
    df["line_no"] = pd.to_numeric(df["line_no"], errors="coerce").astype("Int64")
    df["lat"] = pd.to_numeric(df["lat"], errors="coerce")
    df["lng"] = pd.to_numeric(df["lng"], errors="coerce")

    # Drop obviously invalid rows (safe)
    df = df.dropna(subset=["line_no", "ext_station_code", "station_name_kr", "lat", "lng", "as_of_date"])

    # Build SQL
    out_lines = []
    out_lines.append("-- Auto-generated. Execute on Aiven MySQL via Workbench.")
    out_lines.append("SET NAMES utf8mb4;")
    out_lines.append("SET FOREIGN_KEY_CHECKS=0;")
    if args.truncate:
        out_lines.append(f"TRUNCATE TABLE `{args.table}`;")
    out_lines.append("")

    def row_to_values(r):
        line_no = int(r["line_no"])
        ext_station_code = sql_escape(str(r["ext_station_code"]).strip())
        station_name_kr = sql_escape(str(r["station_name_kr"]).strip())

        lat = float(r["lat"])
        lng = float(r["lng"])

        opened = str(r["station_opened_date"]).strip()
        opened_sql = "NULL" if opened == "" or opened.lower() == "nan" else f"'{sql_escape(opened)}'"

        asof = sql_escape(str(r["as_of_date"]).strip())
        src_file = sql_escape(str(r["src_file"]).strip())

        return f"({line_no},'{ext_station_code}','{station_name_kr}',{lat:.7f},{lng:.7f},{opened_sql},'{asof}','{src_file}')"

    rows = [row_to_values(r) for _, r in df.iterrows()]

    for i in range(0, len(rows), args.chunk):
        chunk_rows = rows[i:i+args.chunk]
        out_lines.append(
            f"INSERT INTO `{args.table}` "
            "(line_no, ext_station_code, station_name_kr, lat, lng, station_opened_date, as_of_date, src_file)\n"
            "VALUES\n  " + ",\n  ".join(chunk_rows) + ";\n"
        )

    out_lines.append("SET FOREIGN_KEY_CHECKS=1;")

    with open(args.out_sql, "w", encoding="utf-8", newline="\n") as f:
        f.write("\n".join(out_lines))

    print("OK")
    print("  input:", args.db_csv)
    print("  rows:", len(rows))
    print("  output:", args.out_sql)
    print("  chunk:", args.chunk)

if __name__ == "__main__":
    main()