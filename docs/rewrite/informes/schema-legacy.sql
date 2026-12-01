CREATE TABLE "migrations"(
  "id" integer primary key autoincrement not null,
  "migration" varchar not null,
  "batch" integer not null
);
CREATE TABLE "password_reset_tokens"(
  "email" varchar not null,
  "token" varchar not null,
  "created_at" datetime,
  primary key("email")
);
CREATE TABLE "sessions"(
  "id" varchar not null,
  "user_id" integer,
  "ip_address" varchar,
  "user_agent" text,
  "payload" text not null,
  "last_activity" integer not null,
  primary key("id")
);
CREATE INDEX "sessions_user_id_index" on "sessions"("user_id");
CREATE INDEX "sessions_last_activity_index" on "sessions"("last_activity");
CREATE TABLE "cache"(
  "key" varchar not null,
  "value" text not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE INDEX "cache_expiration_index" on "cache"("expiration");
CREATE TABLE "cache_locks"(
  "key" varchar not null,
  "owner" varchar not null,
  "expiration" integer not null,
  primary key("key")
);
CREATE INDEX "cache_locks_expiration_index" on "cache_locks"("expiration");
CREATE TABLE "jobs"(
  "id" integer primary key autoincrement not null,
  "queue" varchar not null,
  "payload" text not null,
  "attempts" integer not null,
  "reserved_at" integer,
  "available_at" integer not null,
  "created_at" integer not null
);
CREATE INDEX "jobs_queue_index" on "jobs"("queue");
CREATE TABLE "job_batches"(
  "id" varchar not null,
  "name" varchar not null,
  "total_jobs" integer not null,
  "pending_jobs" integer not null,
  "failed_jobs" integer not null,
  "failed_job_ids" text not null,
  "options" text,
  "cancelled_at" integer,
  "created_at" integer not null,
  "finished_at" integer,
  primary key("id")
);
CREATE TABLE "failed_jobs"(
  "id" integer primary key autoincrement not null,
  "uuid" varchar not null,
  "connection" text not null,
  "queue" text not null,
  "payload" text not null,
  "exception" text not null,
  "failed_at" datetime not null default CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs"("uuid");
CREATE TABLE "permissions"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "module" varchar not null,
  "action" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE TABLE "roles"(
  "id" integer primary key autoincrement not null,
  "key" varchar not null,
  "name" varchar not null,
  "description" varchar not null,
  "status" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "roles_key_unique" on "roles"("key");
CREATE TABLE "role_permissions"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "role_id" integer not null,
  "permission_id" integer not null,
  foreign key("role_id") references "roles"("id") on delete cascade on update cascade,
  foreign key("permission_id") references "permissions"("id") on delete cascade on update cascade
);
CREATE TABLE "users"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "email" varchar not null,
  "email_verified_at" datetime,
  "password" varchar not null,
  "remember_token" varchar,
  "created_at" datetime,
  "updated_at" datetime,
  "cedula" varchar not null,
  "telefono" varchar,
  "role_id" integer,
  "second_name" varchar,
  "last_name" varchar not null,
  "second_last_name" varchar,
  "status" tinyint(1) not null default '1',
  "deleted_at" datetime,
  "suspended_until" datetime,
  foreign key("role_id") references "roles"("id") on delete set null
);
CREATE UNIQUE INDEX "users_cedula_unique" on "users"("cedula");
CREATE UNIQUE INDEX "users_email_unique" on "users"("email");
CREATE TABLE "authors"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "status" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE TABLE "book_collections"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "status" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "disable" tinyint(1) not null default '0'
);
CREATE UNIQUE INDEX "book_collections_code_unique" on "book_collections"(
  "code"
);
CREATE TABLE "locations"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "status" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "disable" tinyint(1) not null default '0'
);
CREATE UNIQUE INDEX "locations_code_unique" on "locations"("code");
CREATE TABLE "book_categories"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "code" varchar not null,
  "status" tinyint(1) not null default '1',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE UNIQUE INDEX "book_categories_code_unique" on "book_categories"("code");
CREATE UNIQUE INDEX "permissions_module_action_unique" on "permissions"(
  "module",
  "action"
);
CREATE UNIQUE INDEX "role_permissions_role_id_permission_id_unique" on "role_permissions"(
  "role_id",
  "permission_id"
);
CREATE TABLE "author_book"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "author_id" integer not null,
  "book_id" integer not null,
  foreign key("author_id") references "authors"("id") on delete cascade on update cascade,
  foreign key("book_id") references "books"("id") on delete cascade on update cascade
);
CREATE UNIQUE INDEX "author_book_author_id_book_id_unique" on "author_book"(
  "author_id",
  "book_id"
);
CREATE TABLE "book_category_book"(
  "id" integer primary key autoincrement not null,
  "created_at" datetime,
  "updated_at" datetime,
  "book_category_id" integer not null,
  "book_id" integer not null,
  foreign key("book_category_id") references "book_categories"("id") on delete cascade on update cascade,
  foreign key("book_id") references "books"("id") on delete cascade on update cascade
);
CREATE UNIQUE INDEX "book_category_book_book_category_id_book_id_unique" on "book_category_book"(
  "book_category_id",
  "book_id"
);
CREATE TABLE "loans"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "book_id" integer not null,
  "fecha_prestamo" datetime not null,
  "fecha_devolucion" datetime not null,
  "fecha_retorno" datetime,
  "estado" varchar not null default 'activo',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade on update cascade,
  foreign key("book_id") references "books"("id") on delete cascade on update cascade
);
CREATE TABLE "reservations"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "book_id" integer not null,
  "fecha_reserva" datetime not null,
  "estado" varchar not null default 'pendiente',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade on update cascade,
  foreign key("book_id") references "books"("id") on delete cascade on update cascade
);
CREATE TABLE "book_cases"(
  "id" integer primary key autoincrement not null,
  "location_id" integer not null,
  "name" varchar not null,
  "code" varchar not null,
  "type" varchar not null,
  "status" tinyint(1) not null default '1',
  "disable" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("location_id") references "locations"("id") on delete cascade on update cascade
);
CREATE UNIQUE INDEX "book_cases_location_id_code_unique" on "book_cases"(
  "location_id",
  "code"
);
CREATE TABLE "books"(
  "id" integer primary key autoincrement not null,
  "titulo" varchar not null,
  "isbn" varchar not null,
  "descripcion" text,
  "imagen_portada" varchar,
  "stock" integer not null default('0'),
  "estado" varchar not null default('disponible'),
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "book_collection_id" integer,
  foreign key("book_collection_id") references "book_collections"("id") on delete set null on update cascade
);
CREATE UNIQUE INDEX "books_isbn_unique" on "books"("isbn");
CREATE TABLE "donors"(
  "id" integer primary key autoincrement not null,
  "name" varchar not null,
  "status" tinyint(1) not null default '1',
  "disable" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime
);
CREATE TABLE "book_copies"(
  "id" integer primary key autoincrement not null,
  "book_id" integer not null,
  "book_case_id" integer not null,
  "cota" varchar not null,
  "barcode" varchar not null,
  "shelf_level" varchar not null,
  "condition" varchar not null,
  "status" tinyint(1) not null default '1',
  "disable" tinyint(1) not null default '0',
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("book_id") references "books"("id") on delete cascade on update cascade,
  foreign key("book_case_id") references "book_cases"("id") on delete cascade on update cascade
);
CREATE UNIQUE INDEX "book_copies_barcode_unique" on "book_copies"("barcode");
CREATE TABLE "transactions"(
  "id" integer primary key autoincrement not null,
  "user_id" integer not null,
  "donor_id" integer,
  "type" varchar not null,
  "code" varchar not null,
  "status" varchar not null,
  "reading_desk" varchar,
  "transaction_date" datetime not null,
  "due_date" datetime,
  "return_date" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("user_id") references "users"("id") on delete cascade on update cascade,
  foreign key("donor_id") references "donors"("id") on delete set null on update cascade
);
CREATE UNIQUE INDEX "transactions_code_unique" on "transactions"("code");
CREATE TABLE "transaction_details"(
  "id" integer primary key autoincrement not null,
  "transaction_id" integer not null,
  "book_copy_id" integer not null,
  "status" varchar not null,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  foreign key("transaction_id") references "transactions"("id") on delete cascade on update cascade,
  foreign key("book_copy_id") references "book_copies"("id") on delete cascade on update cascade
);
CREATE TABLE "fines"(
  "id" integer primary key autoincrement not null,
  "loan_id" integer,
  "monto" numeric,
  "motivo" varchar not null,
  "pagada" tinyint(1) not null default('0'),
  "fecha_pago" datetime,
  "created_at" datetime,
  "updated_at" datetime,
  "deleted_at" datetime,
  "user_id" integer not null,
  "transaction_id" integer,
  "transaction_detail_id" integer,
  "book_copy_id" integer,
  "tipo" varchar not null,
  "status" varchar not null default('PENDIENTE'),
  "dias_suspension" integer,
  "suspension_hasta" datetime,
  "created_by" integer,
  foreign key("created_by") references users("id") on delete set null on update cascade,
  foreign key("book_copy_id") references book_copies("id") on delete set null on update cascade,
  foreign key("transaction_detail_id") references transaction_details("id") on delete set null on update cascade,
  foreign key("transaction_id") references transactions("id") on delete set null on update cascade,
  foreign key("user_id") references users("id") on delete cascade on update cascade,
  foreign key("loan_id") references loans("id") on delete cascade on update cascade
);
CREATE TABLE "activity_log"(
  "id" integer primary key autoincrement not null,
  "log_name" varchar,
  "description" text not null,
  "subject_type" varchar,
  "subject_id" integer,
  "causer_type" varchar,
  "causer_id" integer,
  "properties" text,
  "created_at" datetime,
  "updated_at" datetime,
  "event" varchar,
  "batch_uuid" varchar
);
CREATE INDEX "subject" on "activity_log"("subject_type", "subject_id");
CREATE INDEX "causer" on "activity_log"("causer_type", "causer_id");
CREATE INDEX "activity_log_log_name_index" on "activity_log"("log_name");
CREATE INDEX "users_role_id_idx" on "users"("role_id");
CREATE INDEX "roleperms_perm_role_idx" on "role_permissions"(
  "permission_id",
  "role_id"
);
CREATE INDEX "authorbook_book_auth_idx" on "author_book"(
  "book_id",
  "author_id"
);
CREATE INDEX "catbook_book_cat_idx" on "book_category_book"(
  "book_id",
  "book_category_id"
);
CREATE INDEX "books_estado_idx" on "books"("estado");
CREATE INDEX "books_collection_idx" on "books"("book_collection_id");
CREATE INDEX "copies_book_status_idx" on "book_copies"("book_id", "status");
CREATE INDEX "copies_cota_idx" on "book_copies"("cota");
CREATE INDEX "copies_case_idx" on "book_copies"("book_case_id");
CREATE INDEX "copies_status_disable_idx" on "book_copies"("status", "disable");
CREATE INDEX "loans_user_estado_idx" on "loans"("user_id", "estado");
CREATE INDEX "loans_book_idx" on "loans"("book_id");
CREATE INDEX "resvs_user_estado_idx" on "reservations"("user_id", "estado");
CREATE INDEX "resvs_book_idx" on "reservations"("book_id");
CREATE INDEX "fines_user_status_tipo_idx" on "fines"(
  "user_id",
  "status",
  "tipo"
);
CREATE INDEX "fines_status_tipo_idx" on "fines"("status", "tipo");
CREATE INDEX "fines_susp_hasta_idx" on "fines"("suspension_hasta");
CREATE INDEX "fines_trx_id_idx" on "fines"("transaction_id");
CREATE INDEX "fines_copy_id_idx" on "fines"("book_copy_id");
CREATE INDEX "fines_created_by_idx" on "fines"("created_by");
CREATE INDEX "fines_loan_id_idx" on "fines"("loan_id");
CREATE INDEX "trx_type_status_idx" on "transactions"("type", "status");
CREATE INDEX "trx_date_idx" on "transactions"("transaction_date");
CREATE INDEX "trx_status_due_idx" on "transactions"("status", "due_date");
CREATE INDEX "trx_user_id_idx" on "transactions"("user_id");
CREATE INDEX "trx_donor_id_idx" on "transactions"("donor_id");
CREATE INDEX "trxdet_trx_status_idx" on "transaction_details"(
  "transaction_id",
  "status"
);
CREATE INDEX "trxdet_copy_status_idx" on "transaction_details"(
  "book_copy_id",
  "status"
);

INSERT INTO migrations VALUES(1,'0001_01_01_000000_create_users_table',1);
INSERT INTO migrations VALUES(2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO migrations VALUES(3,'0001_01_01_000002_create_jobs_table',1);
INSERT INTO migrations VALUES(4,'2026_05_10_223915_add_cedula_and_telefono_to_users_table',1);
INSERT INTO migrations VALUES(5,'2026_06_07_215603_create_permissions_table',1);
INSERT INTO migrations VALUES(6,'2026_06_07_225313_create_roles_table',1);
INSERT INTO migrations VALUES(7,'2026_06_07_230243_create_role_permissions_table',1);
INSERT INTO migrations VALUES(8,'2026_06_07_234300_add_user_role_relationship',1);
INSERT INTO migrations VALUES(9,'2026_06_07_234816_add_missing_user_fields',1);
INSERT INTO migrations VALUES(10,'2026_08_16_000001_add_soft_deletes_to_existing_tables',1);
INSERT INTO migrations VALUES(11,'2026_08_16_000002_create_authors_table',1);
INSERT INTO migrations VALUES(12,'2026_08_24_000001_create_book_collections_table',1);
INSERT INTO migrations VALUES(13,'2026_08_24_000002_create_locations_table',1);
INSERT INTO migrations VALUES(14,'2026_08_24_000003_create_book_categories_table',1);
INSERT INTO migrations VALUES(15,'2026_08_29_000001_fix_nullable_user_fields',1);
INSERT INTO migrations VALUES(16,'2026_08_30_000001_add_unique_constraint_to_permissions_table',1);
INSERT INTO migrations VALUES(17,'2026_08_30_000002_add_unique_constraint_to_role_permissions_table',1);
INSERT INTO migrations VALUES(18,'2026_08_31_000001_create_books_table',1);
INSERT INTO migrations VALUES(19,'2026_08_31_000002_create_author_book_table',1);
INSERT INTO migrations VALUES(20,'2026_08_31_000003_create_book_category_book_table',1);
INSERT INTO migrations VALUES(21,'2026_08_31_000004_create_loans_table',1);
INSERT INTO migrations VALUES(22,'2026_08_31_000005_create_reservations_table',1);
INSERT INTO migrations VALUES(23,'2026_08_31_000006_create_fines_table',1);
INSERT INTO migrations VALUES(24,'2026_08_31_000007_add_disable_to_locations_table',1);
INSERT INTO migrations VALUES(25,'2026_08_31_000008_create_book_cases_table',1);
INSERT INTO migrations VALUES(26,'2026_08_31_000009_add_disable_to_book_collections_table',1);
INSERT INTO migrations VALUES(27,'2026_08_31_000010_add_book_collection_id_to_books_table',1);
INSERT INTO migrations VALUES(28,'2026_08_31_000011_create_donors_table',1);
INSERT INTO migrations VALUES(29,'2026_08_31_000012_create_book_copies_table',1);
INSERT INTO migrations VALUES(30,'2026_08_31_000013_create_transactions_table',1);
INSERT INTO migrations VALUES(31,'2026_08_31_000014_create_transaction_details_table',1);
INSERT INTO migrations VALUES(32,'2026_09_14_000015_update_fines_table_for_sanctions',1);
INSERT INTO migrations VALUES(33,'2026_09_14_000016_add_suspended_until_to_users_table',1);
INSERT INTO migrations VALUES(34,'2026_09_18_033145_create_activity_log_table',1);
INSERT INTO migrations VALUES(35,'2026_09_18_033146_add_event_column_to_activity_log_table',1);
INSERT INTO migrations VALUES(36,'2026_09_18_033147_add_batch_uuid_column_to_activity_log_table',1);
INSERT INTO migrations VALUES(37,'2026_09_18_041423_add_performance_indexes_to_tables',1);
