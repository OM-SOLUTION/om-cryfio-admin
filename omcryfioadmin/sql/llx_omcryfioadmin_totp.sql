-- Two-factor state, one row per user.
-- secret: encrypted key shared with the authenticator app.
-- date_activation: empty until a first code proves the app is linked.
-- last_timestep: 30-second step of the last accepted code, never accepted again.
-- failed_attempts, locked_until: lockout after repeated wrong codes.
-- date_reset_request: set when the user asks for a reset, emptied when they sign in.
CREATE TABLE llx_omcryfioadmin_totp
(
    rowid           integer AUTO_INCREMENT PRIMARY KEY,
    fk_user         integer             NOT NULL,
    secret          varchar(255)        NOT NULL,
    date_creation   datetime            NOT NULL,
    date_activation datetime,
    last_timestep   bigint,
    failed_attempts integer   DEFAULT 0 NOT NULL,
    locked_until    datetime,
    date_reset_request datetime,
    tms             timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;
