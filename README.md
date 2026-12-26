# Xây dựng website hỗ trợ tìm kiếm khách sạn – tỉnh Vĩnh Long

Website giúp du khách tìm nơi lưu trú trên địa bàn **tỉnh Vĩnh Long mới** (gồm Vĩnh Long, Bến Tre cũ và Trà Vinh cũ). Người dùng có thể tìm khách sạn, homestay, nhà nghỉ, resort theo vùng, xã/phường, loại hình, hạng sao và giá, xem vị trí trên bản đồ, rồi tạo phiếu đặt phòng.

🔗 **Xem website (bản tĩnh):** https://tontiendat.github.io/csn-da24tta-tontiendat-timkiemkhachsan/

📦 **Mã nguồn:** https://github.com/TontienDat/csn-da24tta-tontiendat-timkiemkhachsan

---

## Thông tin đồ án

| | |
|---|---|
| Đề tài | Xây dựng website hỗ trợ tìm kiếm khách sạn |
| Học phần | Đồ án cơ sở ngành |
| Sinh viên | Tôn Tiến Đạt |
| MSSV | 110124022 |
| Lớp | DA24TTA |
| Giảng viên hướng dẫn | ThS. Võ Thành C |

---

## Tính năng

**Dành cho người dùng**
- Tìm kiếm nơi lưu trú, gõ có dấu hoặc không dấu đều được.
- Lọc theo vùng, xã/phường, loại hình, hạng sao, khoảng giá và điểm tham quan gần đó.
- Bản đồ Google Maps hiển thị vị trí từng nơi lưu trú.
- Trang chi tiết: địa chỉ, giá tham khảo, tiện ích, số điện thoại, nút so sánh giá trên Google Hotels.
- Lưu nơi yêu thích (♡).
- Tạo phiếu đặt phòng: chọn ngày trên lịch, nhập họ tên và số điện thoại, xem số đêm và tiền tạm tính.
- Trang **Phiếu của tôi**: theo dõi trạng thái phiếu (Chờ liên hệ / Đã xác nhận / Đã hủy), hủy phiếu.
- Giới thiệu điểm tham quan, ảnh cảnh đẹp, kinh nghiệm lưu trú và form liên hệ.

**Dành cho quản trị viên** (chỉ có ở bản động)
- Đăng nhập trang quản trị.
- Tổng quan: số nơi lưu trú đang hiển thị, phiếu chờ liên hệ, phiếu đã xác nhận, tin liên hệ chưa đọc, phiếu mới nhất.
- Quản lý phiếu đặt phòng: xác nhận, chuyển về chờ, hủy, xóa, tìm kiếm và lọc theo trạng thái.
- Quản lý nơi lưu trú: thêm, sửa, ẩn/hiện, xóa.
- Xem tin nhắn liên hệ.
- Đổi mật khẩu.

---

## Công nghệ sử dụng

| Phần | Công nghệ |
|---|---|
| Giao diện | HTML5, CSS3, JavaScript (thuần, không dùng framework) |
| Máy chủ | PHP 8 (PDO) |
| Cơ sở dữ liệu | MySQL / MariaDB |
| Môi trường chạy thử | XAMPP 8.2 |
| Bản đồ | Google Maps (nhúng iframe) |
| Đưa lên mạng | GitHub Pages (bản tĩnh) |

Website có **hai chế độ chạy**:
- **Bản tĩnh** (GitHub Pages hoặc mở thẳng `index.html`): dữ liệu có sẵn trong `script.js`, phiếu đặt phòng lưu trên trình duyệt (localStorage).
- **Bản động** (XAMPP, mở `index.php`): dữ liệu lấy từ MySQL, phiếu đặt phòng và tin nhắn liên hệ được lưu vào cơ sở dữ liệu, có trang quản trị.

> GitHub Pages chỉ chạy được HTML, CSS, JS nên trên link GitHub website chạy ở bản tĩnh. Muốn dùng phần PHP và trang quản trị, hãy chạy trên máy bằng XAMPP như hướng dẫn bên dưới.

---

## Cấu trúc thư mục

```
├── index.html            Giao diện trang chủ
├── index.php             Trang chủ bản động (đọc dữ liệu từ MySQL)
├── style.css             Toàn bộ giao diện
├── script.js             Xử lý tìm kiếm, lọc, bản đồ, đặt phòng
├── api/
│   ├── config.php        Thông tin kết nối cơ sở dữ liệu
│   ├── db.php            Hàm kết nối và hàm dùng chung
│   ├── phieu.php         API tạo phiếu, cập nhật trạng thái, hủy phiếu
│   └── lien-he.php       API lưu tin nhắn liên hệ
├── admin/                Trang quản trị
│   ├── login.php         Đăng nhập
│   ├── index.php         Tổng quan
│   ├── phieu.php         Quản lý phiếu đặt phòng
│   ├── khach-san.php     Danh sách nơi lưu trú
│   ├── sua-khach-san.php Thêm / sửa nơi lưu trú
│   ├── lien-he.php       Tin nhắn liên hệ
│   └── doi-mat-khau.php  Đổi mật khẩu
├── database/
│   └── khachsan_vinhlong.sql   File tạo cơ sở dữ liệu và dữ liệu mẫu
└── HUONG-DAN-XAMPP.md    Hướng dẫn cài đặt chi tiết
```

---

## Cơ sở dữ liệu

Tên cơ sở dữ liệu: `khachsan_vinhlong`

| Bảng | Nội dung |
|---|---|
| `xa_phuong` | 46 xã, phường có nơi lưu trú, chia theo 3 vùng |
| `khach_san` | 187 nơi lưu trú: tên, loại hình, hạng sao, giá, địa chỉ, tọa độ, tiện ích |
| `phieu_dat_phong` | Phiếu đặt phòng: mã phiếu, khách, ngày nhận/trả, số đêm, tạm tính, trạng thái |
| `lien_he` | Tin nhắn gửi từ form liên hệ |
| `quan_tri` | Tài khoản quản trị (mật khẩu mã hóa bằng bcrypt) |

---

## Cách chạy bản động trên máy (XAMPP)

1. Cài **XAMPP** (bản có PHP 8), mở **XAMPP Control Panel**, bấm **Start** ở dòng **Apache** và **MySQL**.
2. Lấy mã nguồn về thư mục `C:\xampp\htdocs\khachsan` bằng một trong hai cách:
   - Dùng Git (mở CMD):
     ```
     cd C:\xampp\htdocs
     git clone https://github.com/TontienDat/csn-da24tta-tontiendat-timkiemkhachsan.git khachsan
     ```
   - Hoặc trên GitHub bấm **Code → Download ZIP**, giải nén rồi đổi tên thư mục thành `khachsan`.
   Bên trong `khachsan` phải thấy ngay `index.php`, `admin`, `api`, `database`.
3. Mở http://localhost/phpmyadmin, chọn thẻ **Import**, chọn file
   `C:\xampp\htdocs\khachsan\database\khachsan_vinhlong.sql` rồi bấm **Import**.
4. Mở website:

| Địa chỉ | Dùng để |
|---|---|
| http://localhost/khachsan/ | Xem website, tạo phiếu đặt phòng |
| http://localhost/khachsan/admin/ | Trang quản trị |
| http://localhost/phpmyadmin/ | Xem dữ liệu trong MySQL |

> Phải mở đúng http://localhost/khachsan/ thì phiếu mới được lưu vào MySQL. Nếu mở `index.html` trực tiếp hoặc mở link GitHub Pages, website chạy ở bản tĩnh và phiếu chỉ lưu trên trình duyệt.

**Tài khoản quản trị mặc định:** `admin` / `admin123`. Nên đổi mật khẩu ngay sau lần đăng nhập đầu tiên (menu **Đổi mật khẩu**).

Nếu MySQL của bạn có đặt mật khẩu cho tài khoản `root`, sửa dòng `DB_PASS` trong `api/config.php`.

Hướng dẫn chi tiết và cách xử lý lỗi thường gặp: xem [HUONG-DAN-XAMPP.md](HUONG-DAN-XAMPP.md).

---

## Kiểm tra phiếu đặt phòng được lưu vào cơ sở dữ liệu

1. Mở http://localhost/khachsan/, chọn một khách sạn.
2. Trong khung **Tạo phiếu đặt phòng**, chọn ngày nhận và ngày trả, nhập họ tên, số điện thoại rồi bấm **Tạo phiếu đặt phòng**.
3. Mở phpMyAdmin → `khachsan_vinhlong` → bảng `phieu_dat_phong` sẽ thấy phiếu vừa tạo với trạng thái `pending`.
4. Vào trang quản trị → **Phiếu đặt phòng** → bấm **Xác nhận**. Trên website, mục **Phiếu của tôi** sẽ đổi sang **Đã xác nhận**.

---

## Nguồn dữ liệu

- Danh sách cơ sở lưu trú: Cổng thông tin điện tử tỉnh Vĩnh Long (vinhlong.gov.vn).
- Đơn vị hành chính sau sắp xếp: sapnhap.bando.com.vn.
- Hình ảnh: Wikimedia Commons.

Giá và thông tin chỉ mang tính tham khảo, có thể đã thay đổi. Vui lòng gọi trực tiếp cơ sở lưu trú để xác nhận trước khi đến.
