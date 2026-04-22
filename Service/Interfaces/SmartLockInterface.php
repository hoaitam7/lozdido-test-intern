<?php

namespace Service\Interfaces;

interface SmartLockInterface
{
    /**
     * Đăng ký tài khoản smart lock cho householder theo từng nhà cung cấp.
     *
     * @param array $data Dữ liệu đầu vào để đăng ký tài khoản, thường gồm username/password và thông tin householder liên quan.
     * @return array Kết quả trả về sau khi gọi provider, bao gồm trạng thái thành công/thất bại và dữ liệu phản hồi.
     */
    public function registerHouseholder(array $data): array;

    /**
     * Lấy access token cloud của nhà cung cấp từ tài khoản smart lock đã lưu.
     *
     * @param mixed $owner Nguồn dữ liệu chứa tài khoản smart lock, thường là householder đang đăng nhập.
     * @return array Kết quả trả về sau khi gọi API lấy token của provider.
     */
    public function getAccessToken($owner): array;

    public function listDevices($connection): array;

    /**
     * Tạo account hoặc định danh truy cập cho customer trên hệ thống smart lock.
     *
     * @param mixed $customer Thông tin customer dùng để tạo account trên provider.
     * @return mixed Kết quả xử lý của provider cho flow tạo account customer.
     */
    public function createAccount($customer);

    /**
     * Cấp quyền mở khóa cho customer trên một thiết bị cụ thể.
     *
     * @param mixed $customer Thông tin customer cần được cấp quyền.
     * @param mixed $device Thông tin thiết bị smart lock cần được cấp quyền.
     * @return mixed Kết quả xử lý của provider cho flow cấp quyền.
     */
    public function grantAccess($customer, $device);

    /**
     * Thu hồi quyền mở khóa của customer trên một thiết bị cụ thể.
     *
     * @param mixed $customer Thông tin customer cần bị thu hồi quyền.
     * @param mixed $device Thông tin thiết bị smart lock cần thu hồi quyền.
     * @return mixed Kết quả xử lý của provider cho flow thu hồi quyền.
     */
    public function revokeAccess($customer, $device);
}
