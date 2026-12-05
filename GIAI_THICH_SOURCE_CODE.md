# TÀI LIỆU GIẢI THÍCH SOURCE CODE VÀ HƯỚNG DẪN TRẢ LỜI VẤN ĐÁP
**Đồ án:** Seller Assistant Agent – Hệ thống quản lý thiết bị công nghệ & phụ kiện tích hợp AI  
**Công nghệ:** PHP 8.3, Laravel 13, MySQL 8.4, Blade + Bootstrap 5  

---

## MỤC LỤC
1. [Tổng quan kiến trúc & Cấu trúc thư mục](#1-tổng-quan-kiến-trúc)
2. [Cơ sở dữ liệu & Các bảng nghiệp vụ](#2-cơ-sở-dữ-liệu)
3. [Cơ chế Phân quyền (Authentication & Authorization)](#3-cơ-chế-phân-quyền)
4. [Xử lý CRUD Danh mục & Ràng buộc toàn vẹn](#4-crud-danh-mục)
5. [Xử lý CRUD Sản phẩm & Upload ảnh chuẩn](#5-crud-sản-phẩm)
6. [Top 10 câu hỏi thầy cô hay hỏi nhất & Cách trả lời](#6-top-10-câu-hỏi-vấn-đáp)

---

<a name="1-tổng-quan-kiến-trúc"></a>
## 1. TỔNG QUAN KIẾN TRÚC (MÔ HÌNH MVC)

Dự án áp dụng chặt chẽ kiến trúc **MVC (Model - View - Controller)** tiêu chuẩn của Laravel:

* **Model (`app/Models/`):**
  * `User.php`: Đại diện cho người dùng, chứa logic phân quyền (`isAdmin()`, `isEmployee()`).
  * `Category.php`: Danh mục sản phẩm, có quan hệ `hasMany` với `Product`.
  * `Product.php`: Sản phẩm, có quan hệ `belongsTo` với `Category`, `hasMany` với các bảng con (`specifications`, `reviews`,...). Chứa Accessor `image_url` để sinh đường dẫn ảnh an toàn.
* **View (`resources/views/`):**
  * `layouts/app.blade.php`: Giao diện khung dùng chung (Master Layout), tích hợp Sidebar điều hướng theo quyền, Topbar, Bootstrap 5 CDN và Icons.
  * `auth/login.blade.php`: Màn hình đăng nhập.
  * `categories/`: Thư mục view quản lý danh mục (`index`, `create`, `edit`).
  * `products/`: Thư mục view quản lý sản phẩm (`index`, `create`, `edit`, `show`).
* **Controller (`app/Http/Controllers/`):**
  * `AuthController.php`: Xử lý đăng nhập (`Auth::attempt`), tái tạo session (`session()->regenerate()`) và đăng xuất an toàn.
  * `CategoryController.php`: Xử lý toàn bộ logic nghiệp vụ danh mục.
  * `ProductController.php`: Xử lý CRUD sản phẩm, upload/xóa ảnh và tự động tạo slug duy nhất.

---

<a name="2-cơ-sở-dữ-liệu"></a>
## 2. CƠ SỞ DỮ LIỆU & RÀNG BUỘC TOÀN VẸN (7 BẢNG)

Hệ thống được thiết kế gồm 7 bảng nghiệp vụ rõ ràng:
1. `users`: Tài khoản nội bộ, có cột `role` dạng `ENUM('admin', 'employee')`.
2. `categories`: Danh mục (`id`, `name`, `slug` unique, `description`).
3. `products`: Sản phẩm (`id`, `category_id`, `name`, `slug` unique, `price`, `cost_price`, `image`, `status`).
4. `specifications`: Thông số kỹ thuật (`product_id`, `key`, `value`) – Khóa unique `(product_id, key)`.
5. `reviews`: Đánh giá của khách (`product_id`, `rating`, `content`, `sentiment`, `ai_reply`,...).
6. `description_histories`: Lịch sử AI sinh mô tả (`product_id`, `user_id`, `content`, `tone`,...).
7. `pricing_suggestions`: Lịch sử AI đề xuất giá & khuyến mãi (`product_id`, `user_id`, `suggested_price`,...).

### Điểm kỹ thuật quan trọng cần nhớ:
* **Khóa ngoại RESTRICT:** Cột `products.category_id` liên kết đến `categories.id` với `onDelete('restrict')`. Mục đích: Không cho phép xóa danh mục nếu trong danh mục đó vẫn còn sản phẩm.
* **Khóa ngoại CASCADE:** Các bảng `specifications`, `reviews`, `description_histories`, `pricing_suggestions` liên kết đến `products.id` với `onDelete('cascade')`. Mục đích: Khi xóa sản phẩm, toàn bộ dữ liệu phụ thuộc của sản phẩm đó tự động được dọn dẹp sạch sẽ ở mức cơ sở dữ liệu.

---

<a name="3-cơ-chế-phân-quyền"></a>
## 3. CƠ CHẾ PHÂN QUYỀN (ROLE MIDDLEWARE)

* **Không dùng thư viện nặng (như Spatie):** Để giữ hệ thống nhẹ, dễ bảo trì và phù hợp đồ án, em tự viết Middleware tùy biến: `app/Http/Middleware/RoleMiddleware.php`.
* **Cách hoạt động:**
  1. Middleware nhận tham số danh sách các quyền được phép: `public function handle(Request $request, Closure $next, ...$roles)`.
  2. Kiểm tra nếu user chưa đăng nhập hoặc `!in_array(auth()->user()->role, $roles)` $\rightarrow$ ngắt kết nối với mã lỗi `abort(403, 'Unauthorized')`.
  3. Đăng ký alias `'role'` trong file cấu hình gốc `bootstrap/app.php`.
* **Áp dụng trong `routes/web.php`:**
  * Nhóm `role:admin`: Module Danh mục (`/categories`), Dashboard, Đề xuất giá AI.
  * Nhóm `role:admin,employee`: Module Sản phẩm (`/products`), Đánh giá (`/reviews`).
  * Nhân viên cố tình gõ link `/categories` trên trình duyệt sẽ nhận ngay **HTTP 403 Forbidden**.
  * Trên giao diện (`layouts/app.blade.php`), dùng `@if(auth()->user()->isAdmin())` để ẩn/hiện menu tương ứng.

---

<a name="4-crud-danh-mục"></a>
## 4. QUẢN LÝ DANH MỤC & XỬ LÝ LỖI KHÓA NGOẠI

* **Tự sinh Slug:** Sử dụng hàm `Str::slug($name)`. Nếu slug bị trùng trong DB, hàm `generateUniqueSlug()` tự động chạy vòng lặp kiểm tra và thêm hậu tố `-1`, `-2`, `-3`...
* **Bắt lỗi khóa ngoại khi Xóa:**
  Trong `CategoryController@destroy`:
  ```php
  try {
      $category->delete();
      return redirect()->route('categories.index')->with('success', 'Đã xóa danh mục.');
  } catch (QueryException $e) {
      // Bắt mã lỗi MySQL 1451 (Cannot delete or update a parent row: a foreign key constraint fails)
      return redirect()->route('categories.index')
          ->with('error', 'Không thể xóa danh mục vì đang có sản phẩm liên kết.');
  }
  ```
  $\rightarrow$ Giúp hệ thống không bị crash (lỗi 500) mà trả về thông báo tiếng Việt thân thiện cho người dùng.

---

<a name="5-crud-sản-phẩm"></a>
## 5. QUẢN LÝ SẢN PHẨM & XỬ LÝ HÌNH ẢNH

* **Chuẩn lưu trữ hình ảnh của Laravel:**
  * Không lưu trực tiếp vào thư mục `public/` (để tránh rủi ro bảo mật và dễ thay đổi storage driver sau này).
  * Ảnh được tải lên lưu vào `storage/app/public/products` thông qua disk `public`.
  * Tạo liên kết vật lý (**NTFS Junction** trên Windows/Laragon) từ `public/storage` trỏ sang `storage/app/public`.
* **Xử lý ảnh khi Cập nhật (`update`):**
  * Nếu người dùng **không chọn ảnh mới**: Dùng `unset($validated['image'])` để giữ nguyên ảnh cũ trong DB (tránh việc gán `null` làm mất ảnh).
  * Nếu người dùng **chọn ảnh mới**: Lưu ảnh mới trước $\rightarrow$ cập nhật DB thành công $\rightarrow$ sau đó mới xóa file ảnh cũ khỏi đĩa qua `Storage::disk('public')->delete($oldImage)`.
* **Accessor hiển thị ảnh (`Product.php`):**
  ```php
  public function getImageUrlAttribute(): ?string {
      if ($this->image && Storage::disk('public')->exists($this->image)) {
          return Storage::disk('public')->url($this->image);
      }
      return null;
  }
  ```
  $\rightarrow$ Tự động kiểm tra file có thật trên đĩa không. Nếu file bị xóa hoặc không có ảnh, trả về `null` để giao diện hiển thị ảnh placeholder thay vì icon ảnh vỡ.

---

<a name="6-top-10-câu-hỏi-vấn-đáp"></a>
## 6. TOP 10 CÂU HỎI THẦY CÔ HAY HỎI NHẤT & CÁCH TRẢ LỜI

### Câu 1: "Em phân quyền người dùng như thế nào trong project?"
> **Trả lời:** "Dạ thưa thầy/cô, hệ thống có 2 vai trò là Admin và Employee được lưu ở cột `role` trong bảng `users`. Em tự xây dựng một Middleware tên là `RoleMiddleware` kiểm tra role của user đang đăng nhập. Ở file `routes/web.php`, em bọc các route vào middleware tương ứng, ví dụ `role:admin` cho Danh mục và `role:admin,employee` cho Sản phẩm. Nếu nhân viên cố tình truy cập link của Admin thì hệ thống lập tức chặn bằng mã lỗi HTTP 403. Ngoài ra ở giao diện Blade, em dùng điều kiện `@if(auth()->user()->isAdmin())` để ẩn hiện menu tương ứng."

### Câu 2: "Tại sao em không lưu ảnh trực tiếp vào thư mục `public/` mà lại lưu qua `storage/app/public`?"
> **Trả lời:** "Dạ, đây là cơ chế chuẩn Filesystem Abstraction của Laravel. Việc tách biệt thư mục lưu trữ (`storage/app`) giúp bảo vệ mã nguồn, tránh việc user tải trực tiếp các file thực thi nguy hiểm vào web root. Đồng thời sau này nếu dự án mở rộng chuyển từ lưu trữ cục bộ (Local disk) sang lưu trữ đám mây như Amazon S3 hay Cloudflare R2, em chỉ cần đổi cấu hình trong `.env` mà không phải sửa lại code trong Controller."

### Câu 3: "Khi sửa sản phẩm mà người dùng không upload ảnh mới, làm sao em không làm mất ảnh cũ?"
> **Trả lời:** "Dạ trong hàm `update()` của `ProductController`, em kiểm tra nếu `$request->hasFile('image')` là false thì em gọi `unset($validated['image'])`. Như vậy khi gọi `$product->update($validated)`, Eloquent sẽ không cập nhật cột `image`, giữ nguyên giá trị ảnh cũ đang có trong database."

### Câu 4: "Cơ chế tự tạo Slug hoạt động ra sao? Nếu hai sản phẩm trùng tên thì sao?"
> **Trả lời:** "Dạ, em dùng hàm `Str::slug($name)` để chuyển đổi tên có dấu thành dạng không dấu cách nhau bằng dấu gạch ngang. Sau đó em viết hàm kiểm tra trong database: nếu slug đó đã tồn tại, em dùng vòng lặp `while` để tự động cộng thêm số đếm phía sau như `-1`, `-2`, `-3` cho đến khi đảm bảo slug là duy nhất. Khi cập nhật, em có loại trừ ID của chính sản phẩm đó để không bị báo trùng với chính nó."

### Câu 5: "Quan hệ giữa Category và Product được thiết kế thế nào? Nếu xóa danh mục có sản phẩm thì chuyện gì xảy ra?"
> **Trả lời:** "Dạ, đây là quan hệ 1-N (Một danh mục có nhiều sản phẩm). Bảng `products` có khóa ngoại `category_id` tham chiếu đến `categories.id` với ràng buộc `ON DELETE RESTRICT`. Nếu danh mục đang có sản phẩm liên kết mà bấm xóa, MySQL sẽ chặn lại và ném ra lỗi. Trong Controller em dùng khối `try...catch (QueryException $e)` để bắt lỗi này và thông báo rõ ràng cho người dùng là 'Không thể xóa vì còn sản phẩm liên kết', tránh để ứng dụng bị lỗi 500."

### Câu 6: "Tại sao khi xóa sản phẩm thì thông số kỹ thuật và đánh giá của nó lại tự mất?"
> **Trả lời:** "Dạ vì trong các migration của bảng con (`specifications`, `reviews`, `description_histories`,...), em đều thiết lập khóa ngoại `product_id` có ràng buộc `onDelete('cascade')`. Do đó khi gọi `$product->delete()`, MySQL Engine ở tầng cơ sở dữ liệu sẽ tự động xóa sạch các bản ghi liên quan để đảm bảo tính toàn vẹn dữ liệu."

### Câu 7: "Form HTML chỉ có method GET và POST, tại sao trong code em lại dùng được PUT và DELETE?"
> **Trả lời:** "Dạ trình duyệt web thuần chỉ hỗ trợ GET và POST. Tuy nhiên Laravel hỗ trợ cơ chế **Method Spoofing**: trong form em dùng `@method('PUT')` hoặc `@method('DELETE')`. Bản chất lệnh này sẽ sinh ra một trường ẩn `<input type="hidden" name="_method" value="PUT">`. Khi request gửi lên, Middleware của Laravel sẽ đọc trường `_method` này và điều hướng đến đúng Action tương ứng theo chuẩn RESTful API."

### Câu 8: "Em bảo vệ ứng dụng trước các lỗ hổng bảo mật phổ biến như thế nào?"
> **Trả lời:** "Dạ:
> 1. **Chống CSRF:** Tất cả form POST, PUT, DELETE đều bắt buộc có thẻ `@csrf` để sinh token chống giả mạo request từ trang web khác.
> 2. **Chống SQL Injection:** Em dùng hoàn toàn Eloquent ORM và Query Builder, Laravel tự động dùng Prepared Statements (PDO parameter binding) nên tham số không thể bị chèn mã độc SQL.
> 3. **Chống XSS:** Cú pháp `{{ $bien }}` của Blade tự động escape các ký tự HTML qua hàm `htmlspecialchars()`.
> 4. **Bảo mật mật khẩu:** Mật khẩu trong UserSeeder và Auth được băm bằng thuật toán `Bcrypt` thông qua `Hash::make()`."

### Câu 9: "Validate dữ liệu được thực hiện ở đâu?"
> **Trả lời:** "Dạ em validate 2 lớp:
> - Ở Client: Thẻ input HTML có các thuộc tính `required`, `maxlength`, `min`, `accept` để phản hồi nhanh cho người dùng.
> - Ở Server: Đây là lớp bắt buộc, em dùng hàm `$request->validate()` trong Controller để kiểm tra kiểu dữ liệu, dung lượng file ảnh tối đa 2MB, định dạng file, kiểm tra tồn tại danh mục trong DB... Nếu sai, Laravel tự động redirect về kèm mảng lỗi `$errors` và hàm `old()` để giữ lại dữ liệu người dùng vừa nhập."

### Câu 10: "Mục tiêu tổng thể của đồ án và hướng phát triển tiếp theo là gì?"
> **Trả lời:** "Dạ, đồ án của em là **Seller Assistant Agent** - hệ thống quản trị nội bộ dành cho người bán thiết bị công nghệ và phụ kiện có tích hợp trợ lý AI. Hiện tại em đã hoàn thành nền tảng xác thực, phân quyền 2 vai trò Admin/Employee, CRUD Danh mục và CRUD Sản phẩm cơ bản cùng quản lý hình ảnh. Hướng tiếp theo em sẽ làm tiếp quản lý thông số kỹ thuật chi tiết, quản lý đánh giá và tích hợp OpenAI API cho 3 chức năng thông minh: Tạo mô tả tự động, Phân tích đánh giá khách hàng và Đề xuất giá khuyến mãi."
