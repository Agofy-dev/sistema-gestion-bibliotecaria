-- Esquema final en español — Sistema de Gestión Bibliotecaria Casa Ramos Sucre
-- Generado: 2026-11-30 (F9).
-- Motor del snapshot: SQLite (PostgreSQL 17.12 no accesible desde este Mac).
-- El esquema lógico es el mismo: 21 tablas de negocio + 9 de framework.
-- Las 3 vistas son PostgreSQL-only y se incluyen al final.
-- Para el dump canónico de PostgreSQL: php artisan migrate:fresh --seed + pg_dump.

-- ============================================================
-- TABLAS, COLUMNAS, ÍNDICES Y FKs (snapshot SQLite)
-- ============================================================

CREATE TABLE "migrations" ("id" integer primary key autoincrement not null, "migration" varchar not null, "batch" integer not null);
CREATE TABLE sqlite_sequence(name,seq);
CREATE TABLE "roles" ("id" integer primary key autoincrement not null, "nombre" varchar not null, "descripcion" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime);
CREATE UNIQUE INDEX "roles_nombre_unique" on "roles" ("nombre");
CREATE TABLE "usuarios" ("id" integer primary key autoincrement not null, "primer_nombre" varchar not null, "segundo_nombre" varchar, "primer_apellido" varchar not null, "segundo_apellido" varchar, "cedula" varchar not null, "email" varchar not null, "email_verified_at" datetime, "password" varchar not null, "remember_token" varchar, "rol_id" integer not null, "estado" varchar not null default 'ACTIVA', "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, foreign key("rol_id") references "roles"("id") on delete restrict on update cascade);
CREATE INDEX "usuarios_rol_id_index" on "usuarios" ("rol_id");
CREATE UNIQUE INDEX "usuarios_cedula_unique" on "usuarios" ("cedula");
CREATE UNIQUE INDEX "usuarios_email_unique" on "usuarios" ("email");
CREATE TABLE "password_reset_tokens" ("email" varchar not null, "token" varchar not null, "created_at" datetime, primary key ("email"));
CREATE TABLE "sessions" ("id" varchar not null, "user_id" integer, "ip_address" varchar, "user_agent" text, "payload" text not null, "last_activity" integer not null, primary key ("id"));
CREATE INDEX "sessions_user_id_index" on "sessions" ("user_id");
CREATE INDEX "sessions_last_activity_index" on "sessions" ("last_activity");
CREATE TABLE "cache" ("key" varchar not null, "value" text not null, "expiration" integer not null, primary key ("key"));
CREATE INDEX "cache_expiration_index" on "cache" ("expiration");
CREATE TABLE "cache_locks" ("key" varchar not null, "owner" varchar not null, "expiration" integer not null, primary key ("key"));
CREATE INDEX "cache_locks_expiration_index" on "cache_locks" ("expiration");
CREATE TABLE "jobs" ("id" integer primary key autoincrement not null, "queue" varchar not null, "payload" text not null, "attempts" integer not null, "reserved_at" integer, "available_at" integer not null, "created_at" integer not null);
CREATE INDEX "jobs_queue_index" on "jobs" ("queue");
CREATE TABLE "job_batches" ("id" varchar not null, "name" varchar not null, "total_jobs" integer not null, "pending_jobs" integer not null, "failed_jobs" integer not null, "failed_job_ids" text not null, "options" text, "cancelled_at" integer, "created_at" integer not null, "finished_at" integer, primary key ("id"));
CREATE TABLE "failed_jobs" ("id" integer primary key autoincrement not null, "uuid" varchar not null, "connection" text not null, "queue" text not null, "payload" text not null, "exception" text not null, "failed_at" datetime not null default CURRENT_TIMESTAMP);
CREATE UNIQUE INDEX "failed_jobs_uuid_unique" on "failed_jobs" ("uuid");
CREATE TABLE "activity_log" ("id" integer primary key autoincrement not null, "log_name" varchar, "description" text not null, "subject_type" varchar, "subject_id" integer, "causer_type" varchar, "causer_id" integer, "properties" text, "created_at" datetime, "updated_at" datetime, "event" varchar, "batch_uuid" varchar);
CREATE INDEX "subject" on "activity_log" ("subject_type", "subject_id");
CREATE INDEX "causer" on "activity_log" ("causer_type", "causer_id");
CREATE INDEX "activity_log_log_name_index" on "activity_log" ("log_name");
CREATE TABLE "permisos" ("id" integer primary key autoincrement not null, "codigo" varchar not null, "descripcion" varchar, "created_at" datetime, "updated_at" datetime);
CREATE UNIQUE INDEX "permisos_codigo_unique" on "permisos" ("codigo");
CREATE TABLE "rol_permiso" ("rol_id" integer not null, "permiso_id" integer not null, foreign key("rol_id") references "roles"("id") on delete cascade on update cascade, foreign key("permiso_id") references "permisos"("id") on delete cascade on update cascade, primary key ("rol_id", "permiso_id"));
CREATE TABLE "autores" ("id" integer primary key autoincrement not null, "nombre" varchar not null, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime);
CREATE TABLE "categorias_libro" ("id" integer primary key autoincrement not null, "nombre" varchar not null, "descripcion" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime);
CREATE UNIQUE INDEX "categorias_libro_nombre_unique" on "categorias_libro" ("nombre");
CREATE TABLE "colecciones_libro" ("id" integer primary key autoincrement not null, "nombre" varchar not null, "descripcion" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime);
CREATE UNIQUE INDEX "colecciones_libro_nombre_unique" on "colecciones_libro" ("nombre");
CREATE TABLE "libros" ("id" integer primary key autoincrement not null, "titulo" varchar not null, "isbn" varchar, "edicion" varchar, "ciudad_publicacion" varchar, "editorial" varchar, "anio_publicacion" integer, "numero_paginas" integer, "volumen" varchar, "observaciones" text, "codigo_dewey_cutter" varchar, "imagen_portada" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime);
CREATE UNIQUE INDEX "libros_isbn_unique" on "libros" ("isbn");
CREATE TABLE "autor_libro" ("libro_id" integer not null, "autor_id" integer not null, foreign key("libro_id") references "libros"("id") on delete cascade, foreign key("autor_id") references "autores"("id") on delete cascade, primary key ("libro_id", "autor_id"));
CREATE TABLE "libro_categoria" ("libro_id" integer not null, "categoria_libro_id" integer not null, foreign key("libro_id") references "libros"("id") on delete cascade, foreign key("categoria_libro_id") references "categorias_libro"("id") on delete cascade, primary key ("libro_id", "categoria_libro_id"));
CREATE TABLE "libro_coleccion" ("libro_id" integer not null, "coleccion_libro_id" integer not null, foreign key("libro_id") references "libros"("id") on delete cascade, foreign key("coleccion_libro_id") references "colecciones_libro"("id") on delete cascade, primary key ("libro_id", "coleccion_libro_id"));
CREATE TABLE "donantes" ("id" integer primary key autoincrement not null, "nombre" varchar not null, "tipo_donante" varchar not null, "telefono" varchar, "correo" varchar, "created_at" datetime, "updated_at" datetime, "deleted_at" datetime);
CREATE TABLE "donaciones" ("id" integer primary key autoincrement not null, "donante_id" integer not null, "registrado_por_id" integer not null, "tipo_donacion" varchar not null, "recibida_en" datetime not null, "descripcion" text not null, "observaciones" text, "monto" numeric, "moneda" varchar, "estado" varchar not null default 'RECIBIDA', "decidido_por_id" integer, "decidida_en" datetime, "observaciones_decision" text, "created_at" datetime, "updated_at" datetime, foreign key("donante_id") references "donantes"("id") on delete restrict on update cascade, foreign key("registrado_por_id") references "usuarios"("id"), foreign key("decidido_por_id") references "usuarios"("id") on delete set null);
CREATE INDEX "donaciones_estado_index" on "donaciones" ("estado");
CREATE INDEX "donaciones_tipo_donacion_index" on "donaciones" ("tipo_donacion");
CREATE INDEX "donaciones_recibida_en_index" on "donaciones" ("recibida_en");
CREATE TABLE "ejemplares" ("id" integer primary key autoincrement not null, "libro_id" integer not null, "codigo_barras" varchar not null, "es_restringido" tinyint(1) not null default ('0'), "estado_operativo" varchar not null default ('ACTIVO'), "created_at" datetime, "updated_at" datetime, "deleted_at" datetime, "donacion_id" integer, foreign key("libro_id") references libros("id") on delete restrict on update cascade, foreign key("donacion_id") references "donaciones"("id") on delete set null);
CREATE UNIQUE INDEX "ejemplares_codigo_barras_unique" on "ejemplares" ("codigo_barras");
CREATE INDEX "ejemplares_libro_id_index" on "ejemplares" ("libro_id");
CREATE INDEX "ejemplares_donacion_id_index" on "ejemplares" ("donacion_id");
CREATE TABLE "lecturas" ("id" integer primary key autoincrement not null, "lector_id" integer not null, "ejemplar_id" integer not null, "registrado_por_id" integer not null, "iniciada_en" datetime not null, "finalizada_en" datetime, "created_at" datetime, "updated_at" datetime, foreign key("lector_id") references "usuarios"("id") on delete restrict on update restrict, foreign key("ejemplar_id") references "ejemplares"("id") on delete restrict on update restrict, foreign key("registrado_por_id") references "usuarios"("id") on delete restrict on update restrict);
CREATE UNIQUE INDEX "lecturas_id_ejemplar_unique" on "lecturas" ("id", "ejemplar_id");
CREATE UNIQUE INDEX lecturas_lector_activa ON lecturas (lector_id) WHERE finalizada_en IS NULL;
CREATE UNIQUE INDEX lecturas_ejemplar_activo ON lecturas (ejemplar_id) WHERE finalizada_en IS NULL;
CREATE INDEX lecturas_finalizada_en_index ON lecturas (finalizada_en);
CREATE TABLE "inspecciones" ("id" integer primary key autoincrement not null, "lectura_id" integer not null, "inspeccionado_por_id" integer not null, "inspeccionada_en" datetime not null, "resultado" varchar not null, "observaciones" text, "corrige_inspeccion_id" integer, "created_at" datetime, "updated_at" datetime, foreign key("lectura_id") references "lecturas"("id") on delete restrict on update restrict, foreign key("inspeccionado_por_id") references "usuarios"("id") on delete restrict on update restrict, foreign key("corrige_inspeccion_id", "lectura_id") references "inspecciones"("id", "lectura_id") on delete restrict on update restrict);
CREATE UNIQUE INDEX "inspecciones_id_lectura_unique" on "inspecciones" ("id", "lectura_id");
CREATE UNIQUE INDEX "inspecciones_corrige_unique" on "inspecciones" ("corrige_inspeccion_id");
CREATE TABLE "incidencias" ("id" integer primary key autoincrement not null, "lector_id" integer not null, "registrado_por_id" integer not null, "ocurrida_en" datetime not null, "descripcion" text not null, "observaciones" text, "lectura_id" integer, "ejemplar_id" integer, "estado" varchar not null default 'PENDIENTE', "created_at" datetime, "updated_at" datetime, foreign key("lector_id") references "usuarios"("id") on delete restrict on update restrict, foreign key("registrado_por_id") references "usuarios"("id") on delete restrict on update restrict, foreign key("lectura_id") references "lecturas"("id") on delete restrict on update restrict, foreign key("ejemplar_id") references "ejemplares"("id") on delete restrict on update restrict, foreign key("lectura_id", "ejemplar_id") references "lecturas"("id", "ejemplar_id") on delete restrict on update restrict);
CREATE INDEX "incidencias_lector_id_ocurrida_en_index" on "incidencias" ("lector_id", "ocurrida_en");
CREATE INDEX "incidencias_estado_index" on "incidencias" ("estado");
CREATE TABLE "reglas_sancion" ("id" integer primary key autoincrement not null, "conducta" varchar not null, "gravedad" varchar not null, "tipo_medida" varchar not null, "dias_duracion" integer, "activa" tinyint(1) not null default '1', "created_at" datetime, "updated_at" datetime);
CREATE INDEX "reglas_sancion_gravedad_index" on "reglas_sancion" ("gravedad");
CREATE INDEX "reglas_sancion_tipo_medida_index" on "reglas_sancion" ("tipo_medida");
CREATE INDEX "reglas_sancion_activa_index" on "reglas_sancion" ("activa");
CREATE TABLE "regla_sancion_permiso" ("regla_sancion_id" integer not null, "permiso_id" integer not null, foreign key("regla_sancion_id") references "reglas_sancion"("id") on delete cascade on update cascade, foreign key("permiso_id") references "permisos"("id") on delete cascade on update cascade, primary key ("regla_sancion_id", "permiso_id"));
CREATE TABLE "sanciones" ("id" integer primary key autoincrement not null, "incidencia_id" integer not null, "regla_sancion_id" integer not null, "decidido_por_id" integer not null, "aplicada_en" datetime not null, "estado" varchar not null default 'VIGENTE', "vence_en" datetime, "cerrada_en" datetime, "cerrado_por_id" integer, "conducta_instantanea" varchar not null, "gravedad_instantanea" varchar not null, "medida_instantanea" varchar not null, "dias_duracion_instantanea" integer, "created_at" datetime, "updated_at" datetime, foreign key("incidencia_id") references "incidencias"("id") on delete restrict on update restrict, foreign key("regla_sancion_id") references "reglas_sancion"("id") on delete restrict on update restrict, foreign key("decidido_por_id") references "usuarios"("id") on delete restrict on update restrict, foreign key("cerrado_por_id") references "usuarios"("id") on delete restrict on update restrict);
CREATE INDEX "sanciones_estado_index" on "sanciones" ("estado");
CREATE INDEX "sanciones_vence_en_index" on "sanciones" ("vence_en");
CREATE UNIQUE INDEX "sanciones_incidencia_id_unique" on "sanciones" ("incidencia_id");
CREATE TABLE "sancion_permiso" ("sancion_id" integer not null, "permiso_id" integer not null, foreign key("sancion_id") references "sanciones"("id") on delete cascade on update cascade, foreign key("permiso_id") references "permisos"("id") on delete cascade on update cascade, primary key ("sancion_id", "permiso_id"));

-- ============================================================
-- VISTAS DERIVADAS (PostgreSQL)
-- ============================================================

CREATE VIEW v_estado_ejemplar AS
            SELECT
                e.id AS ejemplar_id,
                insp.resultado AS condicion_fisica,
                (act.id IS NOT NULL) AS tiene_lectura_activa,
                (
                    e.estado_operativo = 'ACTIVO'
                    AND act.id IS NULL
                    AND (insp.resultado IS NULL OR insp.resultado = 'BUENAS_CONDICIONES')
                ) AS esta_disponible
            FROM ejemplares e
            LEFT JOIN LATERAL (
                SELECT i.resultado
                FROM inspecciones i
                INNER JOIN lecturas l ON l.id = i.lectura_id
                WHERE l.ejemplar_id = e.id
                  AND NOT EXISTS (
                      SELECT 1 FROM inspecciones c
                      WHERE c.corrige_inspeccion_id = i.id
                  )
                ORDER BY i.inspeccionada_en DESC, i.id DESC
                LIMIT 1
            ) insp ON TRUE
            LEFT JOIN LATERAL (
                SELECT l.id
                FROM lecturas l
                WHERE l.ejemplar_id = e.id
                  AND l.finalizada_en IS NULL
                LIMIT 1
            ) act ON TRUE;

CREATE VIEW v_inspecciones_validas AS
            SELECT i.*
            FROM inspecciones i
            WHERE NOT EXISTS (
                SELECT 1
                FROM inspecciones c
                WHERE c.corrige_inspeccion_id = i.id
            );

CREATE VIEW v_restricciones_activas AS
            SELECT
                inc.lector_id,
                s.id AS sancion_id,
                sp.permiso_id,
                p.codigo AS permiso_codigo
            FROM sanciones s
            INNER JOIN incidencias inc ON inc.id = s.incidencia_id
            INNER JOIN sancion_permiso sp ON sp.sancion_id = s.id
            INNER JOIN permisos p ON p.id = sp.permiso_id
            WHERE s.estado = 'VIGENTE';

