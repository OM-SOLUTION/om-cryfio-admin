-- Codes are searched by user and deleted together with the user.
ALTER TABLE llx_omcryfioadmin_recovery_code
    ADD INDEX idx_omcryfioadmin_recovery_code_fk_user (fk_user);
ALTER TABLE llx_omcryfioadmin_recovery_code
    ADD CONSTRAINT fk_omcryfioadmin_recovery_code_fk_user FOREIGN KEY (fk_user) REFERENCES llx_user (rowid) ON DELETE CASCADE;
