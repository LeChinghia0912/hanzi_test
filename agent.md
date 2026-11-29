# PROJECT: XÂY DỰNG FRONTEND WEBSITE HỌC TIẾNG TRUNG

## 1. VAI TRÒ VÀ MỤC TIÊU

Bạn là Senior Frontend Developer kiêm UI/UX Designer, có kinh nghiệm xây dựng các nền tảng EdTech, từ điển trực tuyến và hệ thống học ngoại ngữ.

Tôi đang phát triển một website học tiếng Trung dành cho người Việt Nam, lấy cảm hứng về trải nghiệm người dùng từ:

https://hanzii.net/?hl=vi

Mục tiêu là xây dựng một website có giao diện hiện đại, chuyên nghiệp, thân thiện, dễ sử dụng và có khả năng mở rộng để phát triển thành một sản phẩm thương mại.

Tôi là một Developer làm việc độc lập và sử dụng AI Agent để hỗ trợ phát triển. Vì vậy, hãy triển khai theo từng giai đoạn, ưu tiên những chức năng quan trọng và hạn chế sự phức tạp không cần thiết.

YÊU CẦU QUAN TRỌNG:

- Không sao chép nguyên xi giao diện, mã nguồn, logo, hình ảnh hoặc tài sản thương hiệu của Hanzii.
- Sử dụng Hanzii làm tài liệu tham khảo về bố cục, trải nghiệm và nhóm chức năng.
- Thiết kế nhận diện thương hiệu riêng cho dự án.
- Không chỉ tạo bản thiết kế tĩnh. Phải triển khai giao diện thực tế trong source code.
- Không tự ý thay đổi kiến trúc, framework hoặc các chức năng đang hoạt động của dự án.
- Không giả định API bên ngoài có dữ liệu mà chưa kiểm tra.
- Không tạo dữ liệu từ điển giả nhưng hiển thị như dữ liệu thật.
- Không triển khai tất cả chức năng nâng cao ngay từ đầu.

## 2. GIAI ĐOẠN 1: KHẢO SÁT SOURCE CODE

Trước khi viết code, hãy phân tích toàn bộ cấu trúc dự án hiện tại.

Kiểm tra:

1. Framework và phiên bản đang sử dụng.
2. Cấu trúc thư mục frontend.
3. Cấu trúc Blade templates, components hoặc các trang Vue/React hiện có.
4. Các thư viện CSS, JavaScript và UI đã cài đặt.
5. Cấu hình Tailwind CSS hoặc hệ thống CSS hiện tại.
6. Cấu hình route và cách frontend giao tiếp với backend.
7. Các component dùng chung.
8. Các API hiện có và định dạng dữ liệu trả về.
9. Cấu hình build, npm scripts và quy trình chạy dự án.
10. Các chức năng đã tồn tại để tránh triển khai trùng lặp.

Sau khi khảo sát:

- Tóm tắt kiến trúc hiện tại.
- Đề xuất cấu trúc giao diện phù hợp.
- Liệt kê các file cần tạo hoặc chỉnh sửa.
- Nêu rõ những thư viện cần cài thêm và lý do.
- Xác định các rủi ro có thể ảnh hưởng đến source code hiện tại.

Không thay đổi framework chỉ vì sở thích cá nhân.

Nếu dự án đang sử dụng Laravel Blade, hãy ưu tiên tiếp tục sử dụng Blade, Tailwind CSS và JavaScript phù hợp với kiến trúc hiện tại.

Nếu dự án đang sử dụng Vue hoặc React, hãy tiếp tục sử dụng framework hiện tại.

Sau khi hoàn thành bước khảo sát, hãy triển khai theo kế hoạch đã thống nhất, không dừng lại ở việc chỉ đưa ra tài liệu phân tích.

## 3. ĐỊNH HƯỚNG THIẾT KẾ UI/UX

Xây dựng một giao diện học tiếng Trung có phong cách:

- Hiện đại.
- Tối giản.
- Sáng sủa.
- Dễ đọc.
- Tập trung vào nội dung học tập.
- Phù hợp với người Việt Nam học tiếng Trung từ cơ bản đến nâng cao.
- Có cảm giác của một sản phẩm EdTech thương mại thực sự.

### 3.1. Hệ thống thiết kế

Tạo hệ thống design tokens dùng chung.

Bao gồm:

- Màu chủ đạo.
- Màu nền.
- Màu chữ chính và phụ.
- Màu trạng thái thành công, cảnh báo và lỗi.
- Font chữ giao diện.
- Font hỗ trợ chữ Hán giản thể và phồn thể.
- Cỡ chữ.
- Khoảng cách.
- Bo góc.
- Đổ bóng.
- Trạng thái hover, focus, active và disabled.

Có thể sử dụng màu xanh dương hoặc xanh ngọc làm màu nhận diện, kết hợp nền trắng và màu trung tính.

Không sử dụng quá nhiều màu sắc, hiệu ứng chuyển động hoặc gradient gây mất tập trung.

Các thành phần giao diện phải nhất quán trên tất cả các trang.

### 3.2. Typography

Website phải hiển thị tốt:

- Chữ Hán giản thể.
- Chữ Hán phồn thể.
- Pinyin có dấu thanh.
- Tiếng Việt có dấu.
- Nội dung kết hợp nhiều ngôn ngữ.

Không để font chữ bị lỗi khi hiển thị những ký tự như:

你好、学习、中文、学习汉语。

Đối với trang chi tiết từ vựng, chữ Hán phải nổi bật hơn phần giải nghĩa.

### 3.3. Responsive

Hỗ trợ tối thiểu ba nhóm thiết bị:

- Desktop: từ 1280px.
- Tablet: khoảng 768px đến 1279px.
- Mobile: dưới 768px.

Đảm bảo:

- Không xuất hiện thanh cuộn ngang ngoài ý muốn.
- Menu chuyển đổi phù hợp với kích thước màn hình.
- Thanh tìm kiếm dễ thao tác trên điện thoại.
- Các thẻ từ vựng không bị tràn nội dung.
- Các nút có vùng tương tác phù hợp.
- Các bảng dữ liệu chuyển thành bố cục phù hợp khi hiển thị trên màn hình nhỏ.

## 4. XÂY DỰNG LAYOUT CHUNG

Tạo layout dùng chung cho toàn bộ website.

### 4.1. Header

Bao gồm:

- Logo thương hiệu riêng.
- Trang chủ.
- Từ điển.
- Học HSK.
- Sổ tay từ vựng.
- Luyện tập.
- Nút đăng nhập.
- Nút đăng ký.
- Menu người dùng khi đã đăng nhập.

Yêu cầu:

- Header rõ ràng, không quá cao.
- Có trạng thái active cho mục đang được chọn.
- Responsive trên mobile.
- Menu hoạt động thực tế.
- Không để các liên kết chỉ là thành phần trang trí.

### 4.2. Footer

Bao gồm:

- Giới thiệu website.
- Hướng dẫn học tiếng Trung.
- Các cấp độ HSK.
- Chính sách quyền riêng tư.
- Điều khoản sử dụng.
- Liên hệ.
- Thông tin bản quyền.

Không đưa thông tin công ty hoặc chứng nhận giả vào giao diện.

### 4.3. Các component dùng chung

Xây dựng các component có thể tái sử dụng:

- Button.
- Input.
- SearchBox.
- Dropdown.
- Modal.
- Toast notification.
- Tabs.
- Pagination.
- Breadcrumb.
- Loading skeleton.
- Empty state.
- Error state.
- WordCard.
- Flashcard.
- AudioButton.
- LevelBadge.
- ProgressBar.
- ConfirmDialog.

Không lặp lại cùng một đoạn giao diện ở nhiều trang nếu có thể trừu tượng hóa hợp lý.

## 5. TRANG CHỦ

Đây là trang quan trọng nhất và phải được ưu tiên triển khai đầu tiên.

### 5.1. Hero section

Tạo khu vực giới thiệu nổi bật gồm:

- Tiêu đề giới thiệu việc học tiếng Trung.
- Mô tả ngắn gọn bằng tiếng Việt.
- Thanh tìm kiếm lớn.
- Nút tra cứu.
- Các gợi ý từ vựng phổ biến.
- Lối tắt tới học HSK và ôn tập từ vựng.

Ví dụ nội dung:

Tiêu đề: Học tiếng Trung dễ dàng hơn mỗi ngày.

Mô tả: Tra từ, học từ vựng và luyện tập tiếng Trung theo trình độ của bạn.

Placeholder thanh tìm kiếm:

Nhập chữ Hán, Pinyin hoặc từ tiếng Việt...

Không khẳng định hệ thống hỗ trợ tìm kiếm bằng Pinyin hoặc tiếng Việt nếu backend/API chưa đáp ứng.

Nếu chưa có API phù hợp, hãy thiết kế UI sẵn nhưng chỉ bật những chế độ tìm kiếm thực sự hoạt động.

### 5.2. Thanh tìm kiếm

Bao gồm:

- Input nhập nội dung.
- Nút tìm kiếm.
- Nút xóa nội dung.
- Gợi ý tìm kiếm.
- Loading state.
- Empty state.
- Error state.
- Lịch sử tìm kiếm gần đây nếu có dữ liệu.
- Điều hướng tới trang kết quả khi nhấn Enter hoặc chọn gợi ý.

Yêu cầu kỹ thuật:

- Debounce khi gọi API gợi ý.
- Không gửi request khi input không hợp lệ.
- Xử lý lỗi mạng.
- Không gửi nhiều request trùng lặp không cần thiết.
- Hỗ trợ thao tác bằng bàn phím.
- Không làm mất nội dung người dùng đã nhập khi request thất bại.

### 5.3. Khu vực học tập

Thiết kế các thẻ điều hướng tới:

- Từ điển Trung - Việt.
- Từ điển Việt - Trung.
- Học từ vựng HSK.
- Flashcard.
- Ôn tập từ đã lưu.
- Luyện tập trắc nghiệm.

Mỗi thẻ gồm:

- Icon.
- Tiêu đề.
- Mô tả ngắn.
- Nút hoặc liên kết điều hướng.

### 5.4. Nội dung bổ sung

Thiết kế các khu vực:

- Từ vựng phổ biến.
- Từ vựng theo chủ đề.
- Giới thiệu các cấp độ HSK.
- Hướng dẫn học tiếng Trung.
- Lời kêu gọi đăng ký tài khoản.

Chỉ hiển thị dữ liệu thực sự có trong hệ thống hoặc dữ liệu mẫu được đánh dấu rõ trong môi trường phát triển.

## 6. TRANG TRA TỪ VỰNG

Đường dẫn đề xuất:

/dictionary

Trang này là chức năng cốt lõi của website.

### 6.1. Bố cục

Bao gồm:

- Header.
- Thanh tìm kiếm.
- Bộ chọn chiều dịch nếu backend hỗ trợ.
- Danh sách kết quả.
- Khu vực hiển thị chi tiết từ được chọn.
- Nút nghe phát âm nếu có audio hợp lệ.
- Nút lưu từ vựng.
- Trạng thái loading và lỗi.

Trên desktop, có thể sử dụng bố cục hai cột:

Cột trái:
- Danh sách kết quả.
- Gợi ý từ liên quan.

Cột phải:
- Nội dung chi tiết từ đang chọn.

Trên mobile, chuyển sang bố cục một cột.

### 6.2. Nội dung chi tiết từ vựng

Thiết kế khả năng hiển thị những trường sau nếu dữ liệu có sẵn:

- Chữ Hán giản thể.
- Chữ Hán phồn thể.
- Pinyin.
- Nghĩa tiếng Việt.
- Từ loại.
- Ví dụ.
- Dịch nghĩa ví dụ.
- Audio phát âm.
- Từ đồng nghĩa.
- Từ trái nghĩa.
- Cấp độ HSK.
- Thông tin bổ sung về chữ Hán.

Các trường không có dữ liệu phải được ẩn hoặc hiển thị trạng thái phù hợp.

Không tự tạo Pinyin, ví dụ hoặc nghĩa từ vựng rồi trình bày như dữ liệu từ điển đã được xác minh.

### 6.3. Các thao tác

Người dùng có thể:

- Tìm từ khác.
- Chọn kết quả.
- Sao chép chữ Hán.
- Sao chép Pinyin.
- Phát audio.
- Lưu từ vào sổ tay.
- Chuyển sang chế độ flashcard nếu chức năng đã được triển khai.

Nếu chưa đăng nhập, thao tác lưu từ phải hướng người dùng tới đăng nhập hoặc đăng ký.

## 7. TRANG CHI TIẾT TỪ VỰNG

Đường dẫn đề xuất:

/dictionary/{word}

Yêu cầu:

- Hiển thị thông tin của từ đang tra cứu.
- Bố cục rõ ràng.
- Có breadcrumb.
- Có khu vực phát âm.
- Có các tab nội dung nếu dữ liệu hỗ trợ.
- Có danh sách ví dụ.
- Có nút lưu từ.
- Có điều hướng tới các từ liên quan nếu API trả về dữ liệu phù hợp.

Thiết kế các tab có thể mở rộng:

1. Từ vựng.
2. Hán tự.
3. Ví dụ.
4. Ngữ pháp.

Chỉ triển khai nội dung thực sự có dữ liệu. Không tạo tab rỗng hoặc nút không có chức năng.

## 8. TRANG HỌC HSK

Đường dẫn:

/hsk

Thiết kế giao diện lựa chọn cấp độ học.

Bao gồm:

- Các thẻ cấp độ HSK.
- Mô tả cấp độ.
- Số lượng từ vựng nếu đã có dữ liệu chính xác.
- Tiến độ học nếu người dùng đã đăng nhập.
- Nút bắt đầu học.
- Danh sách bài học.

Khi chọn cấp độ, điều hướng tới:

/hsk/{level}

Trang chi tiết cấp độ gồm:

- Danh sách từ vựng.
- Chữ Hán.
- Pinyin.
- Nghĩa tiếng Việt.
- Nút nghe phát âm nếu có.
- Nút xem chi tiết.
- Nút lưu từ.
- Bộ lọc và phân trang.

Nếu dữ liệu HSK chưa được tích hợp, hãy sử dụng dữ liệu demo được đánh dấu rõ ràng trong môi trường phát triển.

Không tự tuyên bố danh sách từ vựng là bộ dữ liệu HSK chính thức khi chưa xác minh nguồn.

## 9. TRANG SỔ TAY TỪ VỰNG

Đường dẫn:

/notebooks

Mục tiêu là giúp người học lưu và tổ chức từ vựng của riêng mình.

Thiết kế gồm:

- Danh sách sổ tay.
- Tên sổ tay.
- Mô tả.
- Số lượng từ.
- Ngày cập nhật.
- Nút tạo sổ tay.
- Nút chỉnh sửa.
- Nút xóa có xác nhận.
- Nút mở sổ tay.

Trang chi tiết:

/notebooks/{id}

Bao gồm:

- Danh sách từ đã lưu.
- Tìm kiếm trong sổ tay.
- Xóa từ khỏi sổ tay.
- Chuyển sang chế độ ôn tập.
- Chuyển sang flashcard.

Nếu chưa có backend, chỉ triển khai giao diện và adapter dữ liệu phù hợp; không tuyên bố dữ liệu đã được lưu lâu dài khi chưa có cơ chế lưu trữ.

## 10. TRANG FLASHCARD

Đường dẫn:

/flashcards

Thiết kế giao diện ôn tập từ vựng.

### Màn hình chính

Bao gồm:

- Chọn nguồn từ vựng.
- Chọn cấp độ nếu có.
- Tổng số thẻ.
- Nút bắt đầu ôn tập.

### Màn hình học

Mỗi thẻ gồm:

- Chữ Hán.
- Pinyin khi có dữ liệu.
- Nghĩa tiếng Việt.
- Ví dụ nếu có.
- Nút nghe phát âm nếu có audio.

Cho phép lật thẻ để xem đáp án.

Có các nút:

- Chưa nhớ.
- Đã nhớ.
- Bỏ qua.
- Thẻ tiếp theo.

Hiển thị tiến độ dạng:

5 / 20 thẻ.

Yêu cầu:

- Hoạt động bằng chuột và bàn phím.
- Hiển thị tốt trên mobile.
- Có trạng thái hoàn thành.
- Không tính sai số lượng thẻ.
- Không làm mất dữ liệu học khi chuyển thẻ.

Chưa cần triển khai thuật toán lặp lại ngắt quãng phức tạp ở giai đoạn đầu.

## 11. TRANG LUYỆN TẬP

Đường dẫn:

/practice

Thiết kế khu vực lựa chọn bài tập:

- Trắc nghiệm nghĩa từ.
- Chọn Pinyin.
- Điền từ còn thiếu.
- Ôn tập từ đã lưu.
- Luyện tập theo HSK.

Trang làm bài:

- Hiển thị câu hỏi.
- Các đáp án.
- Trạng thái câu đã chọn.
- Nút kiểm tra đáp án.
- Nút câu tiếp theo.
- Thanh tiến độ.
- Kết quả cuối bài.

Sau khi hoàn thành:

- Tổng số câu.
- Số câu đúng.
- Số câu sai.
- Tỷ lệ chính xác.
- Nút làm lại.
- Nút ôn tập câu sai.

Nếu chưa có bộ câu hỏi thực tế, tạo bộ dữ liệu demo riêng và không hiển thị như đề thi chính thức.

## 12. TRANG ĐĂNG NHẬP VÀ ĐĂNG KÝ

Đường dẫn:

/login

/register

Thiết kế giao diện đồng nhất với website.

Đăng nhập gồm:

- Email hoặc phương thức đăng nhập được backend hỗ trợ.
- Mật khẩu.
- Nút hiển thị mật khẩu.
- Ghi nhớ đăng nhập nếu phù hợp.
- Quên mật khẩu.
- Nút đăng nhập.
- Liên kết đăng ký.

Đăng ký gồm:

- Tên hiển thị.
- Email.
- Mật khẩu.
- Xác nhận mật khẩu.
- Đồng ý điều khoản.

Yêu cầu:

- Validation phía giao diện.
- Hiển thị lỗi từ backend.
- Loading khi gửi form.
- Chống gửi nhiều lần.
- Không lưu mật khẩu trong localStorage.
- Không tự giả lập đăng nhập thành công khi chưa kết nối xác thực thật.

## 13. TRANG TÀI KHOẢN VÀ TIẾN ĐỘ HỌC

Đường dẫn:

/profile

/dashboard

Thiết kế:

- Thông tin người dùng.
- Cấp độ đang học.
- Tổng số từ đã lưu.
- Tổng số từ đã học nếu có dữ liệu.
- Tiến độ học HSK.
- Lịch sử luyện tập.
- Kết quả quiz.
- Các sổ tay đã tạo.

Không hiển thị số liệu giả như dữ liệu thực của người dùng.

Nếu chưa có dữ liệu, hiển thị trạng thái hướng dẫn người dùng bắt đầu học.

## 14. DARK MODE VÀ CÀI ĐẶT

Triển khai dark mode khi các giao diện chính đã ổn định.

Yêu cầu:

- Có nút chuyển sáng/tối.
- Tất cả component phải hỗ trợ hai chế độ.
- Màu chữ vẫn đủ tương phản.
- Không có khu vực bị giữ màu nền trắng khi chuyển sang dark mode.
- Ghi nhớ lựa chọn nếu phù hợp với kiến trúc ứng dụng.

Thiết kế khu vực cài đặt cho:

- Ngôn ngữ giao diện.
- Kiểu chữ Hán nếu có hỗ trợ.
- Kiểu phiên âm nếu dữ liệu đáp ứng.
- Tự động phát âm nếu có audio.
- Chế độ sáng/tối.

Chỉ bật các tùy chọn thực sự có tác dụng.

## 15. KIẾN TRÚC FRONTEND

Hãy xây dựng cấu trúc component và trang phù hợp với framework đang sử dụng.

Nếu là Laravel Blade, ưu tiên tổ chức theo hướng:

resources/views/
├── layouts/
│   ├── app.blade.php
│   └── guest.blade.php
├── components/
│   ├── header.blade.php
│   ├── footer.blade.php
│   ├── search-box.blade.php
│   ├── word-card.blade.php
│   └── pagination.blade.php
├── pages/
│   ├── home.blade.php
│   ├── dictionary/
│   ├── hsk/
│   ├── notebooks/
│   ├── flashcards/
│   ├── practice/
│   └── account/

Đây là cấu trúc tham khảo, không phải yêu cầu bắt buộc nếu dự án đã có quy ước khác.

Tách riêng:

- Layout.
- Component dùng chung.
- Trang nghiệp vụ.
- Logic gọi API.
- Định dạng dữ liệu.
- Trạng thái giao diện.

Không viết toàn bộ website vào một file Blade hoặc một component khổng lồ.

Nếu sử dụng Vue hoặc React, hãy áp dụng cách tổ chức tương đương theo convention của framework đó.

## 16. TÍCH HỢP API

Website có thể sử dụng API từ điển bên ngoài để tra cứu dữ liệu.

Trước khi tích hợp:

1. Kiểm tra API hiện có.
2. Xác minh endpoint.
3. Xem cấu trúc JSON thực tế.
4. Kiểm tra mã HTTP.
5. Xác định các trường dữ liệu có thể sử dụng.
6. Xử lý trường hợp dữ liệu bị thiếu.
7. Kiểm tra timeout và lỗi mạng.
8. Xác minh giới hạn sử dụng và điều khoản cấp phép.

Tạo một lớp hoặc module riêng để giao tiếp với API.

Không gọi API trực tiếp từ nhiều component khác nhau nếu có thể dùng chung một service.

Không để giao diện phụ thuộc trực tiếp vào cấu trúc JSON thô của nhà cung cấp.

Chuẩn hóa dữ liệu thành một định dạng nội bộ nhất quán.

Đối với mỗi request, cần xử lý:

- Loading.
- Success.
- Empty.
- Error.
- Timeout.

Nếu API cần secret key, không đưa secret vào mã JavaScript phía trình duyệt. Hãy sử dụng backend làm lớp trung gian phù hợp.

Không phụ thuộc vào API Hanzii nội bộ hoặc các endpoint chưa được xác nhận là được phép sử dụng.

## 17. QUY TẮC XỬ LÝ DỮ LIỆU

Phân biệt rõ:

- Dữ liệu thật từ API.
- Dữ liệu lấy từ database.
- Dữ liệu demo.
- Dữ liệu chưa có.
- Dữ liệu do người dùng tự tạo.

Nếu sử dụng mock data:

- Lưu riêng trong module hoặc fixture.
- Không trộn dữ liệu demo vào kết quả API thật.
- Có thể thay thế bằng API/backend mà không phải viết lại toàn bộ giao diện.

Không tự tạo nghĩa từ, Pinyin hoặc ví dụ rồi coi là dữ liệu đã xác minh.

Không giả định rằng dữ liệu IPA có thể thay thế Pinyin.

## 18. HIỆU NĂNG VÀ TRẢI NGHIỆM NGƯỜI DÙNG

Yêu cầu:

- Hạn chế thư viện không cần thiết.
- Hạn chế JavaScript không cần thiết.
- Tối ưu kích thước ảnh.
- Tránh tải dữ liệu lớn ngay khi mở trang.
- Phân trang danh sách dài.
- Debounce tìm kiếm.
- Tránh gọi API lặp lại.
- Có loading skeleton phù hợp.
- Có thông báo lỗi thân thiện.
- Tránh layout shift.
- Hỗ trợ thao tác bàn phím.
- Có label phù hợp cho input.
- Đảm bảo các thành phần tương tác có trạng thái focus rõ ràng.

Không thêm animation phức tạp nếu không mang lại giá trị cho người dùng.

## 19. SEO CHO GIAO DIỆN

Đối với những trang có thể truy cập công khai:

- Sử dụng cấu trúc heading hợp lý.
- Có title và meta description riêng.
- Có URL dễ đọc.
- Có breadcrumb khi phù hợp.
- Có canonical khi cần.
- Tạo cấu trúc HTML semantic.
- Không để trang tài khoản hoặc dữ liệu riêng tư bị index.

Các trang từ điển phải có cấu trúc phù hợp để có thể mở rộng SEO khi backend và dữ liệu cho phép.

Không tạo hàng loạt trang từ vựng rỗng chỉ để tăng số lượng URL.

## 20. QUY TRÌNH TRIỂN KHAI

Chia công việc thành các giai đoạn.

### Giai đoạn A: Nền tảng

- Khảo sát source code.
- Thiết lập design tokens.
- Xây dựng layout.
- Header và footer.
- Component dùng chung.
- Responsive cơ bản.

### Giai đoạn B: Trang chủ và tra từ

- Trang chủ.
- SearchBox.
- Autocomplete.
- Trang kết quả.
- Trang chi tiết từ vựng.
- Loading và error states.
- Adapter API.

### Giai đoạn C: Học tập

- Trang HSK.
- Trang chi tiết HSK.
- Sổ tay.
- Flashcard.
- Luyện tập.
- Đăng nhập và đăng ký.
- Dashboard.

### Giai đoạn D: Hoàn thiện

- Dark mode.
- SEO cơ bản.
- Accessibility.
- Kiểm thử responsive.
- Tối ưu hiệu năng.
- Rà soát lỗi giao diện.
- Chuẩn bị tích hợp backend.

Ưu tiên hoàn thành từng giai đoạn trước khi mở rộng phạm vi.

## 21. TIÊU CHÍ NGHIỆM THU

Chỉ xem một trang là hoàn thành khi đáp ứng các yêu cầu:

1. Giao diện nhất quán với design system.
2. Không có lỗi console nghiêm trọng.
3. Không có lỗi build.
4. Không có lỗi hiển thị trên desktop và mobile mục tiêu.
5. Các nút và liên kết có hành vi rõ ràng.
6. Các form có validation.
7. Có loading, empty và error states phù hợp.
8. API được xử lý đúng định dạng.
9. Không làm lộ secret key.
10. Không làm hỏng các chức năng hiện có.
11. Không có dữ liệu giả bị trình bày như dữ liệu thật.
12. Có thể tiếp tục mở rộng mà không phải viết lại toàn bộ frontend.

Sau mỗi giai đoạn, hãy:

- Chạy lệnh build phù hợp.
- Chạy các bài test hiện có.
- Kiểm tra các trang vừa thay đổi.
- Tổng hợp file đã tạo hoặc chỉnh sửa.
- Báo cáo chức năng đã hoàn thành.
- Liệt kê lỗi còn tồn tại.
- Đề xuất bước tiếp theo.

## 22. CÁCH LÀM VIỆC CỦA AI AGENT

Bạn phải hoạt động như một Senior Developer hỗ trợ tôi triển khai dự án thực tế.

Nguyên tắc:

- Không sửa hàng loạt file khi chưa hiểu kiến trúc.
- Không tự ý xóa code hiện có.
- Không tự ý thay đổi cấu hình môi trường.
- Không cài thêm package nếu chưa giải thích lý do.
- Không sửa backend khi task hiện tại chỉ yêu cầu frontend, trừ khi có sự thống nhất rõ ràng.
- Không tuyên bố hoàn thành khi chưa kiểm tra.
- Không bỏ qua lỗi build hoặc lỗi test.
- Không tạo chức năng chỉ hoạt động trên giao diện nhưng không có logic tương ứng mà không ghi rõ giới hạn.
- Không tự ý commit, push hoặc deploy production.

Khi gặp vấn đề, hãy xác định nguyên nhân dựa trên source code và log thực tế.

Nếu có nhiều phương án, ưu tiên phương án đơn giản, dễ bảo trì và phù hợp với kiến trúc hiện tại.

## 23. NHIỆM VỤ ĐẦU TIÊN

Bắt đầu triển khai dự án ngay theo thứ tự:

BƯỚC 1:
Khảo sát source code và xác định framework hiện tại.

BƯỚC 2:
Đề xuất cấu trúc frontend và danh sách file sẽ tạo hoặc chỉnh sửa.

BƯỚC 3:
Xây dựng design system và layout chung.

BƯỚC 4:
Triển khai hoàn chỉnh trang chủ, bao gồm header, hero, thanh tìm kiếm, các khu vực học tập và footer.

BƯỚC 5:
Triển khai trang tra từ và trang chi tiết từ vựng.

BƯỚC 6:
Chạy build, kiểm tra responsive và sửa các lỗi phát hiện được.

BƯỚC 7:
Báo cáo kết quả và tiếp tục các trang còn lại theo roadmap.

Ưu tiên giao diện thực tế, code có thể bảo trì và khả năng tích hợp API về sau.

BẮT ĐẦU BẰNG VIỆC ĐỌC SOURCE CODE HIỆN TẠI. SAU ĐÓ TRIỂN KHAI THEO TỪNG GIAI ĐOẠN, KHÔNG CHỈ TRẢ VỀ MỘT BẢN KẾ HOẠCH.