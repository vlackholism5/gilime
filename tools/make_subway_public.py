import pandas as pd

src = r"data/raw/seoul_subway_station_geo_master/subway_raw_20250814.csv"
dst = r"data/public/subway_station_geo_master.csv"

df = pd.read_csv(src, encoding="euc-kr")

out = pd.DataFrame({
    "line_no": df["호선"].astype(int),
    "ext_station_code": df["고유역번호(외부역코드)"].astype(str).str.strip(),
    "station_name_kr": df["역명"].astype(str).str.strip(),
    "lat": df["위도"].astype(float),
    "lng": df["경도"].astype(float),
    "station_opened_date": df["작성일자"].astype(str),
    "as_of_date": df["작성기준일"].astype(str),
})

out.to_csv(dst, index=False, encoding="utf-8-sig")
print("완료:", dst)
print("행 수:", len(out))

dst2 = r"data/public/subway_station_geo_master.db.csv"
out.to_csv(dst2, index=False, encoding="utf-8", lineterminator="\n")
print("완료:", dst2)

