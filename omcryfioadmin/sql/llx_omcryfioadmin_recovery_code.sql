-- Single-use codes for a lost phone. Only their hashes are stored.
-- date_used: empty while the code can still be used.
CREATE TABLE llx_omcryfioadmin_recovery_code
(
    rowid         integer AUTO_INCREMENT PRIMARY KEY,
    fk_user       integer      NOT NULL,
    code_hash     varchar(255) NOT NULL,
    date_creation datetime     NOT NULL,
    date_used     datetime
) ENGINE=innodb;
