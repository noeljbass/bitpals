CREATE TABLE IF NOT EXISTS bb9_meta (name VARCHAR(64) PRIMARY KEY,value VARCHAR(255) NOT NULL);
CREATE TABLE IF NOT EXISTS bb9_users (id CHAR(32) PRIMARY KEY,username VARCHAR(24) NOT NULL UNIQUE,password_hash VARCHAR(255) NOT NULL,recovery_hash CHAR(64) NOT NULL,auth_version INT NOT NULL DEFAULT 1,created_at BIGINT NOT NULL);
CREATE TABLE IF NOT EXISTS bb9_saves (user_id CHAR(32) PRIMARY KEY,state_json LONGTEXT NOT NULL,revision INT NOT NULL,stream_nonce CHAR(32) NOT NULL,next_seq BIGINT NOT NULL,stream_started BIGINT NOT NULL,last_action_at BIGINT NOT NULL,updated_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb9_pets (id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,species VARCHAR(24) NOT NULL,profile_json TEXT NOT NULL,revision INT NOT NULL,created_at BIGINT NOT NULL,UNIQUE(user_id,species),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb9_sync_receipts (user_id CHAR(32) NOT NULL,request_id CHAR(36) NOT NULL,digest CHAR(64) NOT NULL,response_json LONGTEXT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(user_id,request_id),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE,INDEX bb47_receipt_age (user_id,created_at));
CREATE TABLE IF NOT EXISTS bb9_legacy_backups (user_id CHAR(32) PRIMARY KEY,save_json LONGTEXT NOT NULL,updated_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb9_rate_limits (bucket_key CHAR(64) NOT NULL,bucket BIGINT NOT NULL,hits INT NOT NULL,expires_at BIGINT NOT NULL,PRIMARY KEY(bucket_key,bucket),INDEX bb47_rate_expiry (expires_at));

CREATE TABLE IF NOT EXISTS bb10_rooms (id CHAR(32) PRIMARY KEY,creator_id CHAR(32) NOT NULL,request_id CHAR(36) NOT NULL,kind VARCHAR(8) NOT NULL,capacity INT NOT NULL,status VARCHAR(16) NOT NULL,event_key VARCHAR(64) NOT NULL,result_json LONGTEXT,created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,finished_at BIGINT,UNIQUE(creator_id,request_id),FOREIGN KEY(creator_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb10_entries (room_id CHAR(32) NOT NULL,user_id CHAR(32) NOT NULL,snapshot_json TEXT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(room_id,user_id),FOREIGN KEY(room_id) REFERENCES bb10_rooms(id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb10_rewards (id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,event_key VARCHAR(64) NOT NULL,kind VARCHAR(12) NOT NULL,item_id VARCHAR(32) NOT NULL,room_id CHAR(32) NOT NULL,created_at BIGINT NOT NULL,claimed_at BIGINT,UNIQUE(user_id,event_key,kind,item_id),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE,FOREIGN KEY(room_id) REFERENCES bb10_rooms(id) ON DELETE CASCADE);

CREATE TABLE IF NOT EXISTS bb11_pets (id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,species VARCHAR(24) NOT NULL,profile_json TEXT NOT NULL,revision INT NOT NULL,created_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb11_trades (id CHAR(32) PRIMARY KEY,creator_id CHAR(32) NOT NULL,partner_id CHAR(32) NOT NULL,request_id CHAR(36) NOT NULL,version INT NOT NULL,status VARCHAR(16) NOT NULL,creator_offer LONGTEXT NOT NULL,partner_offer LONGTEXT NOT NULL,creator_confirmed INT NOT NULL DEFAULT 0,partner_confirmed INT NOT NULL DEFAULT 0,created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,completed_at BIGINT,UNIQUE(creator_id,request_id),FOREIGN KEY(creator_id) REFERENCES bb9_users(id) ON DELETE CASCADE,FOREIGN KEY(partner_id) REFERENCES bb9_users(id) ON DELETE CASCADE);

CREATE TABLE IF NOT EXISTS bb15_raids (id CHAR(32) PRIMARY KEY,creator_id CHAR(32),request_id CHAR(36) NOT NULL,event_key VARCHAR(64) NOT NULL,status VARCHAR(16) NOT NULL,ward_total INT NOT NULL,ward_remaining INT NOT NULL,created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,finished_at BIGINT,UNIQUE(creator_id,request_id),FOREIGN KEY(creator_id) REFERENCES bb9_users(id) ON DELETE SET NULL);
CREATE TABLE IF NOT EXISTS bb15_members (raid_id CHAR(32) NOT NULL,user_id CHAR(32) NOT NULL,joined_at BIGINT NOT NULL,damage INT NOT NULL DEFAULT 0,attempts INT NOT NULL DEFAULT 0,PRIMARY KEY(raid_id,user_id),FOREIGN KEY(raid_id) REFERENCES bb15_raids(id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb15_contributions (id CHAR(32) PRIMARY KEY,raid_id CHAR(32) NOT NULL,user_id CHAR(32) NOT NULL,request_id CHAR(36) NOT NULL,digest CHAR(64) NOT NULL,day_bucket BIGINT NOT NULL,damage INT NOT NULL,credited INT NOT NULL,match_json LONGTEXT NOT NULL,created_at BIGINT NOT NULL,UNIQUE(user_id,request_id),FOREIGN KEY(raid_id) REFERENCES bb15_raids(id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);
CREATE TABLE IF NOT EXISTS bb15_rewards (event_key VARCHAR(64) NOT NULL,user_id CHAR(32) NOT NULL,raid_id CHAR(32) NOT NULL,pet_id CHAR(32) NOT NULL,claimed_at BIGINT NOT NULL,PRIMARY KEY(event_key,user_id),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);

CREATE TABLE IF NOT EXISTS bb17_rewards (event_key VARCHAR(64) NOT NULL,user_id CHAR(32) NOT NULL,raid_id CHAR(32) NOT NULL,pet_id CHAR(32) NOT NULL,claimed_at BIGINT NOT NULL,PRIMARY KEY(raid_id,user_id),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE,FOREIGN KEY(raid_id) REFERENCES bb15_raids(id) ON DELETE CASCADE);

CREATE TABLE IF NOT EXISTS bb18_trade_invites (id CHAR(32) PRIMARY KEY,creator_id CHAR(32) NOT NULL,request_id CHAR(36) NOT NULL,status VARCHAR(16) NOT NULL,created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,UNIQUE(creator_id,request_id),FOREIGN KEY(creator_id) REFERENCES bb9_users(id) ON DELETE CASCADE,INDEX bb47_invite_expiry (creator_id,expires_at));

CREATE TABLE IF NOT EXISTS bb21_retired_pets (id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,result_id CHAR(32) NOT NULL,retired_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE);

CREATE TABLE IF NOT EXISTS bb24_checkpoints (user_id CHAR(32) NOT NULL,revision INT NOT NULL,state_blob MEDIUMBLOB NOT NULL,stream_nonce CHAR(32) NOT NULL,next_seq BIGINT NOT NULL,stream_started BIGINT NOT NULL,last_action_at BIGINT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(user_id,revision),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE,INDEX bb47_checkpoint_age (user_id,created_at,revision));

CREATE TABLE IF NOT EXISTS bb31_boss_xp (contribution_id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,pet_id CHAR(32) NOT NULL,xp INT NOT NULL,save_revision INT NOT NULL,created_at BIGINT NOT NULL,INDEX bb31_xp_user_revision (user_id,save_revision),FOREIGN KEY(contribution_id) REFERENCES bb15_contributions(id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb31_devices (selector CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,token_hash CHAR(64) NOT NULL,auth_version INT NOT NULL,expires_at BIGINT NOT NULL,created_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb31_emails (user_id CHAR(32) PRIMARY KEY,email VARCHAR(254) NOT NULL,verified_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb31_account_tokens (token_hash CHAR(64) PRIMARY KEY,user_id CHAR(32) NOT NULL,purpose VARCHAR(12) NOT NULL,email VARCHAR(254) NOT NULL,auth_version INT NOT NULL,expires_at BIGINT NOT NULL,used_at BIGINT,created_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb34_daily (user_id CHAR(32) NOT NULL,stream CHAR(32) NOT NULL,seq BIGINT NOT NULL,bonus_json LONGTEXT NOT NULL,created_at BIGINT NOT NULL,applied_at BIGINT,PRIMARY KEY(user_id,stream,seq),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb55_boss_history (raid_id CHAR(32) NOT NULL,user_id CHAR(32) NOT NULL,event_key VARCHAR(64) NOT NULL,species VARCHAR(24) NOT NULL,won_at BIGINT NOT NULL,pet_id CHAR(32),claimed_at BIGINT,PRIMARY KEY(raid_id,user_id),INDEX bb55_boss_user_species (user_id,species),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb55_boss_xp_archive (contribution_id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,pet_id CHAR(32) NOT NULL,xp INT NOT NULL,save_revision INT NOT NULL,created_at BIGINT NOT NULL,INDEX bb55_xp_user_revision (user_id,save_revision),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb55_cup_reward_archive (user_id CHAR(32) NOT NULL,event_key VARCHAR(64) NOT NULL,kind VARCHAR(12) NOT NULL,item_id VARCHAR(32) NOT NULL,room_id CHAR(32) NOT NULL,claimed_at BIGINT NOT NULL,PRIMARY KEY(user_id,event_key,kind,item_id),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb57_parent_approvals (id CHAR(32) PRIMARY KEY,parent_email VARCHAR(254) NOT NULL,token_hash CHAR(64) NOT NULL UNIQUE,public_allowed INT NOT NULL,notice_version VARCHAR(32) NOT NULL,proof_hash CHAR(64) NOT NULL,proof_blob MEDIUMTEXT NOT NULL,created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,user_id CHAR(32),used_at BIGINT,revoked_at BIGINT,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb57_account_privacy (user_id CHAR(32) PRIMARY KEY,age_band VARCHAR(16) NOT NULL,public_allowed INT NOT NULL,approval_id CHAR(32),created_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb59_terms_acceptance (user_id CHAR(32) PRIMARY KEY,terms_version VARCHAR(32) NOT NULL,accepted_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb67_bitball_rooms (id CHAR(32) PRIMARY KEY,creator_id CHAR(32) NOT NULL,partner_id CHAR(32) NULL,request_id CHAR(36) NOT NULL,status VARCHAR(16) NOT NULL,data_json LONGTEXT NOT NULL,created_at BIGINT NOT NULL,updated_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,UNIQUE (creator_id,request_id),INDEX bitball_partner (partner_id,created_at),INDEX bitball_expiry (expires_at),FOREIGN KEY (creator_id) REFERENCES bb9_users(id) ON DELETE CASCADE,FOREIGN KEY (partner_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb83_habitats (user_id CHAR(32) PRIMARY KEY,owned_json LONGTEXT NOT NULL,selected VARCHAR(32) NOT NULL,revision INT NOT NULL,updated_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb84_activity (user_id CHAR(32) NOT NULL,kind VARCHAR(16) NOT NULL,event_id VARCHAR(96) NOT NULL,payload_json TEXT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(user_id,kind,event_id),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb84_wearables (user_id CHAR(32) PRIMARY KEY,owned_json TEXT NOT NULL,equipped_json LONGTEXT NOT NULL,revision INT NOT NULL,updated_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb87_competitions (event_key VARCHAR(64) PRIMARY KEY,kind VARCHAR(12) NOT NULL,starts_at BIGINT NOT NULL,runs_at BIGINT NOT NULL,status VARCHAR(16) NOT NULL,result_json LONGTEXT,finished_at BIGINT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb87_entries (event_key VARCHAR(64) NOT NULL,user_id CHAR(32) NOT NULL,snapshot_json TEXT NOT NULL,created_at BIGINT NOT NULL,reward_json TEXT,claimed_at BIGINT,PRIMARY KEY(event_key,user_id),FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb87_runs (user_id CHAR(32) NOT NULL,room_id CHAR(32) NOT NULL,turn_no INT NOT NULL,taps INT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(user_id,room_id,turn_no),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb89_drills (id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,status VARCHAR(12) NOT NULL,data_json TEXT NOT NULL,created_at BIGINT NOT NULL,expires_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb89_skills (user_id CHAR(32) NOT NULL,source_id VARCHAR(64) NOT NULL,kind VARCHAR(8) NOT NULL,hits INT NOT NULL,attempts INT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(user_id,source_id,kind),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb89_tests (event_key VARCHAR(64) PRIMARY KEY,controller_id CHAR(32),title VARCHAR(80) NOT NULL,temporary INT NOT NULL,FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(controller_id) REFERENCES bb9_users(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb89_test_rewards (event_key VARCHAR(64) NOT NULL,user_id CHAR(32) NOT NULL,hat VARCHAR(24) NOT NULL,already_owned INT NOT NULL,created_at BIGINT NOT NULL,PRIMARY KEY(event_key,user_id,hat),FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb141_cups (event_key VARCHAR(64) PRIMARY KEY,created_at BIGINT NOT NULL,FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb141_attempts (id CHAR(32) PRIMARY KEY,event_key VARCHAR(64) NOT NULL,user_id CHAR(32) NOT NULL,pet_id CHAR(32) NOT NULL,tier INT NOT NULL,request_id CHAR(36) NOT NULL,digest CHAR(64) NOT NULL,snapshot_json LONGTEXT NOT NULL,status VARCHAR(16) NOT NULL,submitted_at BIGINT NOT NULL,resolved_at BIGINT,UNIQUE(user_id,request_id),FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb141_thrones (event_key VARCHAR(64) NOT NULL,tier INT NOT NULL,attempt_id CHAR(32),champion_json LONGTEXT NOT NULL,defenses INT NOT NULL,updated_at BIGINT NOT NULL,PRIMARY KEY(event_key,tier),FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(attempt_id) REFERENCES bb141_attempts(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb141_duels (id CHAR(32) PRIMARY KEY,event_key VARCHAR(64) NOT NULL,tier INT NOT NULL,round_no INT NOT NULL,challenger_id CHAR(32) NOT NULL,defender_id CHAR(32),match_json LONGTEXT NOT NULL,created_at BIGINT NOT NULL,UNIQUE(event_key,tier,round_no),FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(challenger_id) REFERENCES bb141_attempts(id) ON DELETE CASCADE,FOREIGN KEY(defender_id) REFERENCES bb141_attempts(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb141_locks (pet_id CHAR(32) PRIMARY KEY,user_id CHAR(32) NOT NULL,event_key VARCHAR(64) NOT NULL,attempt_id CHAR(32) NOT NULL,locked_at BIGINT NOT NULL,FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE,FOREIGN KEY(event_key) REFERENCES bb87_competitions(event_key) ON DELETE CASCADE,FOREIGN KEY(attempt_id) REFERENCES bb141_attempts(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb147_playbooks (
 user_id CHAR(32) NOT NULL PRIMARY KEY,
 data_json LONGTEXT NOT NULL,
 revision BIGINT NOT NULL DEFAULT 0,
 updated_at BIGINT NOT NULL,
 FOREIGN KEY (user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb147_playbook_ops (
 user_id CHAR(32) NOT NULL,
 op_id CHAR(36) NOT NULL,
 digest CHAR(64) NOT NULL,
 created_at BIGINT NOT NULL,
 PRIMARY KEY(user_id,op_id),
 FOREIGN KEY (user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb150_news_reads (
 user_id CHAR(32) NOT NULL,
 notification_id VARCHAR(100) NOT NULL,
 read_at BIGINT NOT NULL,
 PRIMARY KEY(user_id,notification_id),
 FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb155_activity_users (
 user_id CHAR(32) PRIMARY KEY,last_seen BIGINT NOT NULL,total_seconds DOUBLE NOT NULL DEFAULT 0,
 FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb155_activity_days (
 user_id CHAR(32) NOT NULL,day_key CHAR(10) NOT NULL,seconds DOUBLE NOT NULL DEFAULT 0,
 PRIMARY KEY(user_id,day_key),FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bb175_history_chunks (
 user_id CHAR(32) NOT NULL,chunk_hash CHAR(64) NOT NULL,
 data_blob MEDIUMBLOB NOT NULL,raw_length INT NOT NULL,
 PRIMARY KEY(user_id,chunk_hash),
 FOREIGN KEY(user_id) REFERENCES bb9_users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci ROW_FORMAT=DYNAMIC;

CREATE TABLE IF NOT EXISTS bb176_db_usage (
 day_key CHAR(10) PRIMARY KEY,sampled_at BIGINT NOT NULL,used_bytes BIGINT NOT NULL,
 data_bytes BIGINT NOT NULL,index_bytes BIGINT NOT NULL,free_bytes BIGINT NOT NULL,
 capacity_bytes BIGINT NOT NULL,table_count INT NOT NULL,details_json TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS bb176_db_alerts (
 id CHAR(32) PRIMARY KEY,created_at BIGINT NOT NULL,level INT NOT NULL,previous_level INT NOT NULL,
 used_bytes BIGINT NOT NULL,capacity_bytes BIGINT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
