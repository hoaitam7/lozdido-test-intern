# IOT Smart Lock System

## 📚 Documents

- [Overview](docs/01-overview.md)
- [Database](docs/02-database.md)
- [Flow](docs/03-flow.md)
- [Architecture](docs/04-architecture.md)
- [Sprint Plan](docs/05-sprint-plan.md)
- [Tasks](docs/06-tasks.md)
- [PR Template](docs/pull_request_template.md)

## API Example

### Create Contract

`POST /api/contracts`

```json
{
  "room_id": 1,
  "customer_id": 12,
  "customer_ids": [12, 13],
  "start_date": "2026-04-21",
  "end_date": "2027-04-20",
  "deposit": 3000000,
  "price": 5000000,
  "monthly_rent": 5000000,
  "status": "active"
}
```

Notes:

- `room_id`: bat buoc, ID phong thuoc chu nha dang dang nhap.
- `customer_id`: bat buoc, ID nguoi dung ten hop dong.
- `customer_ids`: tuy chon, danh sach khach thue thuoc cung phong. Neu co `customer_id` trung trong danh sach thi he thong tu loai bo trung.
- `start_date`, `end_date`: bat buoc, dinh dang `Y-m-d`.
- `deposit`: tuy chon, so tien coc.
- `price`: tuy chon, gia hop dong. Neu bo trong he thong se lay gia cua phong.
- `monthly_rent`: bat buoc, tien thue theo thang.
- `status`: tuy chon, chi nhan `active` hoac `inactive`. Neu bo trong mac dinh la `active`.
