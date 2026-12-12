-- Add customer refund destination and separate return receipt/refund tracking.
-- Existing orders are left with NULL refund details and refund status.

ALTER TABLE `orders`
    ADD COLUMN `refund_account_number` VARCHAR(30) NULL AFTER `return_image`,
    ADD COLUMN `refund_bank_name` VARCHAR(100) NULL AFTER `refund_account_number`,
    ADD COLUMN `refund_account_holder` VARCHAR(100) NULL AFTER `refund_bank_name`,
    ADD COLUMN `refund_status` VARCHAR(30) NULL DEFAULT NULL AFTER `refund_account_holder`,
    ADD COLUMN `refund_method` VARCHAR(30) NULL AFTER `refund_status`,
    ADD COLUMN `refund_transaction_id` VARCHAR(100) NULL AFTER `refund_method`,
    ADD COLUMN `refund_confirmed_at` DATETIME NULL AFTER `refund_transaction_id`,
    ADD COLUMN `refund_confirmed_by` INT NULL AFTER `refund_confirmed_at`,
    ADD COLUMN `return_received_at` DATETIME NULL AFTER `refund_confirmed_by`,
    ADD COLUMN `return_received_by` INT NULL AFTER `return_received_at`;
