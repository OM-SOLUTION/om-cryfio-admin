-- One row per user, deleted together with the user.
ALTER TABLE llx_omcryfioadmin_totp
    ADD UNIQUE INDEX uk_omcryfioadmin_totp_fk_user (fk_user);
ALTER TABLE llx_omcryfioadmin_totp
    ADD CONSTRAINT fk_omcryfioadmin_totp_fk_user FOREIGN KEY (fk_user) REFERENCES llx_user (rowid) ON DELETE CASCADE;
