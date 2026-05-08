<?php

namespace Service\Interfaces;

interface SmartLockInterface
{
    public function registerHouseholder(array $data): array;

    /**
     * Lay access token cloud cua provider tu username/password duoc gui tam thoi.
     *
     * @param mixed $owner Du lieu credential tam thoi cua provider.
     * @return array Ket qua tra ve sau khi goi API lay token cua provider.
     */
    public function getAccessToken($owner): array;

    /**
     * Lấy và chuẩn hóa danh sách thiết bị từ provider.
     *
     * @param mixed $connection Kết nối cloud đang lưu access token của provider.
     * @return array Kết quả trả về sau khi gọi API danh sách thiết bị của provider.
     */
    public function listDevices($connection): array;

    /**
     * Mở khóa thiết bị smart lock thông qua gateway.
     *
     * @param mixed $connection Kết nối cloud đang lưu access token của provider.
     * @param mixed $device Thiết bị nội bộ đã lưu lockId của provider.
     * @return array Kết quả trả về sau khi gọi API mở khóa của provider.
     */
    public function unlockDevice($connection, $device): array;

    /**
     * Khóa thiết bị smart lock thông qua gateway.
     *
     * @param mixed $connection Kết nối cloud đang lưu access token của provider.
     * @param mixed $device Thiết bị nội bộ đã lưu lockId của provider.
     * @return array Kết quả trả về sau khi gọi API khóa của provider.
     */
    public function lockDevice($connection, $device): array;

    public function freezeKey($connection, int $keyId): array;

    public function unfreezeKey($connection, int $keyId): array;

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

    public function grantPasscodeAccess($customer, $device);

    public function grantTemporaryPasscode($payloadSource, $device);
    public function grantCardAccess($customer, $device);

    public function freezeCardAccess($customer, $device);

    public function unfreezeCardAccess($customer, $device);

    /**
     * Thu hồi quyền mở khóa của customer trên một thiết bị cụ thể.
     *
     * @param mixed $customer Thông tin customer cần bị thu hồi quyền.
     * @param mixed $device Thông tin thiết bị smart lock cần thu hồi quyền.
     * @return mixed Kết quả xử lý của provider cho flow thu hồi quyền.
     */
    public function revokeAccess($customer, $device);
}
