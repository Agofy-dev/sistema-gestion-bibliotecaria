-- Esquema final en español — Sistema de Gestión Bibliotecaria Casa Ramos Sucre
-- Generado con pg_dump 17.12 desde la base ramo_sucre (2026-12-01).
-- 21 tablas de negocio + 9 de framework + 3 vistas.

--
-- PostgreSQL database dump
--


-- Dumped from database version 17.12
-- Dumped by pg_dump version 17.12

SET statement_timeout = 0;
SET lock_timeout = 0;
SET idle_in_transaction_session_timeout = 0;
SET transaction_timeout = 0;
SET client_encoding = 'UTF8';
SET standard_conforming_strings = on;
SELECT pg_catalog.set_config('search_path', '', false);
SET check_function_bodies = false;
SET xmloption = content;
SET client_min_messages = warning;
SET row_security = off;

SET default_tablespace = '';

SET default_table_access_method = heap;

--
-- Name: activity_log; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.activity_log (
    id bigint NOT NULL,
    log_name character varying(255),
    description text NOT NULL,
    subject_type character varying(255),
    subject_id bigint,
    causer_type character varying(255),
    causer_id bigint,
    properties json,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    event character varying(255),
    batch_uuid uuid
);


--
-- Name: activity_log_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.activity_log_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: activity_log_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.activity_log_id_seq OWNED BY public.activity_log.id;


--
-- Name: autor_libro; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.autor_libro (
    libro_id bigint NOT NULL,
    autor_id bigint NOT NULL
);


--
-- Name: autores; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.autores (
    id bigint NOT NULL,
    nombre character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: autores_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.autores_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: autores_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.autores_id_seq OWNED BY public.autores.id;


--
-- Name: cache; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache (
    key character varying(255) NOT NULL,
    value text NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: cache_locks; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.cache_locks (
    key character varying(255) NOT NULL,
    owner character varying(255) NOT NULL,
    expiration bigint NOT NULL
);


--
-- Name: categorias_libro; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.categorias_libro (
    id bigint NOT NULL,
    nombre character varying(255) NOT NULL,
    descripcion character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: categorias_libro_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.categorias_libro_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: categorias_libro_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.categorias_libro_id_seq OWNED BY public.categorias_libro.id;


--
-- Name: colecciones_libro; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.colecciones_libro (
    id bigint NOT NULL,
    nombre character varying(255) NOT NULL,
    descripcion character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: colecciones_libro_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.colecciones_libro_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: colecciones_libro_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.colecciones_libro_id_seq OWNED BY public.colecciones_libro.id;


--
-- Name: donaciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.donaciones (
    id bigint NOT NULL,
    donante_id bigint NOT NULL,
    registrado_por_id bigint NOT NULL,
    tipo_donacion character varying(14) NOT NULL,
    recibida_en timestamp(0) with time zone NOT NULL,
    descripcion text NOT NULL,
    observaciones text,
    monto numeric(14,2),
    moneda character varying(10),
    estado character varying(10) DEFAULT 'RECIBIDA'::character varying NOT NULL,
    decidido_por_id bigint,
    decidida_en timestamp(0) with time zone,
    observaciones_decision text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT donaciones_estado_check CHECK (((estado)::text = ANY ((ARRAY['RECIBIDA'::character varying, 'ACEPTADA'::character varying, 'RECHAZADA'::character varying])::text[]))),
    CONSTRAINT donaciones_moneda_check CHECK (((moneda IS NULL) OR ((moneda)::text = ANY ((ARRAY['BOLIVARES'::character varying, 'DOLARES'::character varying, 'EUROS'::character varying])::text[])))),
    CONSTRAINT donaciones_monto_check CHECK (((((tipo_donacion)::text = 'MONETARIA'::text) AND (monto IS NOT NULL) AND (monto > (0)::numeric) AND (moneda IS NOT NULL)) OR (((tipo_donacion)::text <> 'MONETARIA'::text) AND (monto IS NULL) AND (moneda IS NULL)))),
    CONSTRAINT donaciones_tipo_check CHECK (((tipo_donacion)::text = ANY ((ARRAY['BIBLIOGRAFICA'::character varying, 'ARTICULOS'::character varying, 'MONETARIA'::character varying])::text[])))
);


--
-- Name: donaciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.donaciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: donaciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.donaciones_id_seq OWNED BY public.donaciones.id;


--
-- Name: donantes; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.donantes (
    id bigint NOT NULL,
    nombre character varying(200) NOT NULL,
    tipo_donante character varying(16) NOT NULL,
    telefono character varying(30),
    correo character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT donantes_tipo_donante_check CHECK (((tipo_donante)::text = ANY ((ARRAY['PERSONA_NATURAL'::character varying, 'PERSONA_JURIDICA'::character varying])::text[])))
);


--
-- Name: donantes_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.donantes_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: donantes_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.donantes_id_seq OWNED BY public.donantes.id;


--
-- Name: ejemplares; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.ejemplares (
    id bigint NOT NULL,
    libro_id bigint NOT NULL,
    codigo_barras character varying(255) NOT NULL,
    es_restringido boolean DEFAULT false NOT NULL,
    estado_operativo character varying(10) DEFAULT 'ACTIVO'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    donacion_id bigint,
    CONSTRAINT ejemplares_estado_operativo_check CHECK (((estado_operativo)::text = ANY ((ARRAY['ACTIVO'::character varying, 'PERDIDO'::character varying, 'DE_BAJA'::character varying])::text[])))
);


--
-- Name: ejemplares_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.ejemplares_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: ejemplares_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.ejemplares_id_seq OWNED BY public.ejemplares.id;


--
-- Name: failed_jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.failed_jobs (
    id bigint NOT NULL,
    uuid character varying(255) NOT NULL,
    connection text NOT NULL,
    queue text NOT NULL,
    payload text NOT NULL,
    exception text NOT NULL,
    failed_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.failed_jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: failed_jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.failed_jobs_id_seq OWNED BY public.failed_jobs.id;


--
-- Name: incidencias; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.incidencias (
    id bigint NOT NULL,
    lector_id bigint NOT NULL,
    registrado_por_id bigint NOT NULL,
    ocurrida_en timestamp(0) with time zone NOT NULL,
    descripcion text NOT NULL,
    observaciones text,
    lectura_id bigint,
    ejemplar_id bigint,
    estado character varying(12) DEFAULT 'PENDIENTE'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT incidencias_estado_check CHECK (((estado)::text = ANY ((ARRAY['PENDIENTE'::character varying, 'SANCIONADA'::character varying, 'SIN_SANCION'::character varying])::text[])))
);


--
-- Name: incidencias_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.incidencias_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: incidencias_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.incidencias_id_seq OWNED BY public.incidencias.id;


--
-- Name: inspecciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inspecciones (
    id bigint NOT NULL,
    lectura_id bigint NOT NULL,
    inspeccionado_por_id bigint NOT NULL,
    inspeccionada_en timestamp(0) with time zone NOT NULL,
    resultado character varying(20) NOT NULL,
    observaciones text,
    corrige_inspeccion_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT inspecciones_resultado_check CHECK (((resultado)::text = ANY ((ARRAY['BUENAS_CONDICIONES'::character varying, 'CON_DAÑOS'::character varying])::text[])))
);


--
-- Name: inspecciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inspecciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inspecciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inspecciones_id_seq OWNED BY public.inspecciones.id;


--
-- Name: job_batches; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.job_batches (
    id character varying(255) NOT NULL,
    name character varying(255) NOT NULL,
    total_jobs integer NOT NULL,
    pending_jobs integer NOT NULL,
    failed_jobs integer NOT NULL,
    failed_job_ids text NOT NULL,
    options text,
    cancelled_at integer,
    created_at integer NOT NULL,
    finished_at integer
);


--
-- Name: jobs; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.jobs (
    id bigint NOT NULL,
    queue character varying(255) NOT NULL,
    payload text NOT NULL,
    attempts smallint NOT NULL,
    reserved_at integer,
    available_at integer NOT NULL,
    created_at integer NOT NULL
);


--
-- Name: jobs_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.jobs_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: jobs_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.jobs_id_seq OWNED BY public.jobs.id;


--
-- Name: lecturas; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.lecturas (
    id bigint NOT NULL,
    lector_id bigint NOT NULL,
    ejemplar_id bigint NOT NULL,
    registrado_por_id bigint NOT NULL,
    iniciada_en timestamp(0) with time zone NOT NULL,
    finalizada_en timestamp(0) with time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: lecturas_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.lecturas_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: lecturas_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.lecturas_id_seq OWNED BY public.lecturas.id;


--
-- Name: libro_categoria; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.libro_categoria (
    libro_id bigint NOT NULL,
    categoria_libro_id bigint NOT NULL
);


--
-- Name: libro_coleccion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.libro_coleccion (
    libro_id bigint NOT NULL,
    coleccion_libro_id bigint NOT NULL
);


--
-- Name: libros; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.libros (
    id bigint NOT NULL,
    titulo character varying(255) NOT NULL,
    isbn character varying(13),
    edicion character varying(60),
    ciudad_publicacion character varying(100),
    editorial character varying(150),
    anio_publicacion smallint,
    numero_paginas integer,
    volumen character varying(30),
    observaciones text,
    codigo_dewey_cutter character varying(40),
    imagen_portada character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: libros_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.libros_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: libros_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.libros_id_seq OWNED BY public.libros.id;


--
-- Name: migrations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.migrations (
    id integer NOT NULL,
    migration character varying(255) NOT NULL,
    batch integer NOT NULL
);


--
-- Name: migrations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.migrations_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: migrations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.migrations_id_seq OWNED BY public.migrations.id;


--
-- Name: password_reset_tokens; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.password_reset_tokens (
    email character varying(255) NOT NULL,
    token character varying(255) NOT NULL,
    created_at timestamp(0) without time zone
);


--
-- Name: permisos; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permisos (
    id bigint NOT NULL,
    codigo character varying(60) NOT NULL,
    descripcion character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: permisos_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permisos_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permisos_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.permisos_id_seq OWNED BY public.permisos.id;


--
-- Name: regla_sancion_permiso; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.regla_sancion_permiso (
    regla_sancion_id bigint NOT NULL,
    permiso_id bigint NOT NULL
);


--
-- Name: reglas_sancion; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.reglas_sancion (
    id bigint NOT NULL,
    conducta character varying(255) NOT NULL,
    gravedad character varying(5) NOT NULL,
    tipo_medida character varying(25) NOT NULL,
    dias_duracion smallint,
    activa boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT reglas_sancion_duracion_check CHECK (((((tipo_medida)::text = 'SUSPENSION_TEMPORAL'::text) AND (dias_duracion IS NOT NULL) AND (dias_duracion > 0)) OR (((tipo_medida)::text <> 'SUSPENSION_TEMPORAL'::text) AND (dias_duracion IS NULL)))),
    CONSTRAINT reglas_sancion_gravedad_check CHECK (((gravedad)::text = ANY ((ARRAY['BAJO'::character varying, 'MEDIO'::character varying, 'ALTO'::character varying])::text[]))),
    CONSTRAINT reglas_sancion_tipo_medida_check CHECK (((tipo_medida)::text = ANY ((ARRAY['AMONESTACION'::character varying, 'SUSPENSION_TEMPORAL'::character varying, 'REPOSICION_EJEMPLAR'::character varying, 'BLOQUEO_DEFINITIVO'::character varying])::text[])))
);


--
-- Name: reglas_sancion_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.reglas_sancion_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: reglas_sancion_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.reglas_sancion_id_seq OWNED BY public.reglas_sancion.id;


--
-- Name: rol_permiso; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.rol_permiso (
    rol_id bigint NOT NULL,
    permiso_id bigint NOT NULL
);


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    nombre character varying(30) NOT NULL,
    descripcion character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT roles_nombre_check CHECK (((nombre)::text = ANY ((ARRAY['lector'::character varying, 'bibliotecario'::character varying, 'director'::character varying])::text[])))
);


--
-- Name: roles_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.roles_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: roles_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.roles_id_seq OWNED BY public.roles.id;


--
-- Name: sancion_permiso; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sancion_permiso (
    sancion_id bigint NOT NULL,
    permiso_id bigint NOT NULL
);


--
-- Name: sanciones; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sanciones (
    id bigint NOT NULL,
    incidencia_id bigint NOT NULL,
    regla_sancion_id bigint NOT NULL,
    decidido_por_id bigint NOT NULL,
    aplicada_en timestamp(0) with time zone NOT NULL,
    estado character varying(10) DEFAULT 'VIGENTE'::character varying NOT NULL,
    vence_en timestamp(0) with time zone,
    cerrada_en timestamp(0) with time zone,
    cerrado_por_id bigint,
    conducta_instantanea character varying(255) NOT NULL,
    gravedad_instantanea character varying(5) NOT NULL,
    medida_instantanea character varying(25) NOT NULL,
    dias_duracion_instantanea smallint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT sanciones_cierre_check CHECK ((((estado)::text = 'VIGENTE'::text) OR (((medida_instantanea)::text = 'SUSPENSION_TEMPORAL'::text) AND (cerrada_en IS NULL) AND (cerrado_por_id IS NULL)) OR ((cerrada_en IS NOT NULL) AND (cerrado_por_id IS NOT NULL)))),
    CONSTRAINT sanciones_estado_check CHECK (((estado)::text = ANY ((ARRAY['VIGENTE'::character varying, 'LEVANTADA'::character varying, 'CUMPLIDA'::character varying])::text[]))),
    CONSTRAINT sanciones_vence_check CHECK ((((medida_instantanea)::text = 'SUSPENSION_TEMPORAL'::text) OR (vence_en IS NULL)))
);


--
-- Name: sanciones_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sanciones_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sanciones_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sanciones_id_seq OWNED BY public.sanciones.id;


--
-- Name: sessions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sessions (
    id character varying(255) NOT NULL,
    user_id bigint,
    ip_address character varying(45),
    user_agent text,
    payload text NOT NULL,
    last_activity integer NOT NULL
);


--
-- Name: usuarios; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.usuarios (
    id bigint NOT NULL,
    primer_nombre character varying(255) NOT NULL,
    segundo_nombre character varying(255),
    primer_apellido character varying(255) NOT NULL,
    segundo_apellido character varying(255),
    cedula character varying(20) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    rol_id bigint NOT NULL,
    estado character varying(15) DEFAULT 'ACTIVA'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT usuarios_estado_check CHECK (((estado)::text = ANY ((ARRAY['ACTIVA'::character varying, 'DESHABILITADA'::character varying])::text[])))
);


--
-- Name: usuarios_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.usuarios_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: usuarios_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.usuarios_id_seq OWNED BY public.usuarios.id;


--
-- Name: v_estado_ejemplar; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_estado_ejemplar AS
 SELECT e.id AS ejemplar_id,
    insp.resultado AS condicion_fisica,
    (act.id IS NOT NULL) AS tiene_lectura_activa,
    (((e.estado_operativo)::text = 'ACTIVO'::text) AND (act.id IS NULL) AND ((insp.resultado IS NULL) OR ((insp.resultado)::text = 'BUENAS_CONDICIONES'::text))) AS esta_disponible
   FROM ((public.ejemplares e
     LEFT JOIN LATERAL ( SELECT i.resultado
           FROM (public.inspecciones i
             JOIN public.lecturas l ON ((l.id = i.lectura_id)))
          WHERE ((l.ejemplar_id = e.id) AND (NOT (EXISTS ( SELECT 1
                   FROM public.inspecciones c
                  WHERE (c.corrige_inspeccion_id = i.id)))))
          ORDER BY i.inspeccionada_en DESC, i.id DESC
         LIMIT 1) insp ON (true))
     LEFT JOIN LATERAL ( SELECT l.id
           FROM public.lecturas l
          WHERE ((l.ejemplar_id = e.id) AND (l.finalizada_en IS NULL))
         LIMIT 1) act ON (true));


--
-- Name: v_inspecciones_validas; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_inspecciones_validas AS
 SELECT id,
    lectura_id,
    inspeccionado_por_id,
    inspeccionada_en,
    resultado,
    observaciones,
    corrige_inspeccion_id,
    created_at,
    updated_at
   FROM public.inspecciones i
  WHERE (NOT (EXISTS ( SELECT 1
           FROM public.inspecciones c
          WHERE (c.corrige_inspeccion_id = i.id))));


--
-- Name: v_restricciones_activas; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_restricciones_activas AS
 SELECT inc.lector_id,
    s.id AS sancion_id,
    sp.permiso_id,
    p.codigo AS permiso_codigo
   FROM (((public.sanciones s
     JOIN public.incidencias inc ON ((inc.id = s.incidencia_id)))
     JOIN public.sancion_permiso sp ON ((sp.sancion_id = s.id)))
     JOIN public.permisos p ON ((p.id = sp.permiso_id)))
  WHERE ((s.estado)::text = 'VIGENTE'::text);


--
-- Name: activity_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log ALTER COLUMN id SET DEFAULT nextval('public.activity_log_id_seq'::regclass);


--
-- Name: autores id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.autores ALTER COLUMN id SET DEFAULT nextval('public.autores_id_seq'::regclass);


--
-- Name: categorias_libro id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categorias_libro ALTER COLUMN id SET DEFAULT nextval('public.categorias_libro_id_seq'::regclass);


--
-- Name: colecciones_libro id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.colecciones_libro ALTER COLUMN id SET DEFAULT nextval('public.colecciones_libro_id_seq'::regclass);


--
-- Name: donaciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donaciones ALTER COLUMN id SET DEFAULT nextval('public.donaciones_id_seq'::regclass);


--
-- Name: donantes id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donantes ALTER COLUMN id SET DEFAULT nextval('public.donantes_id_seq'::regclass);


--
-- Name: ejemplares id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplares ALTER COLUMN id SET DEFAULT nextval('public.ejemplares_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: incidencias id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias ALTER COLUMN id SET DEFAULT nextval('public.incidencias_id_seq'::regclass);


--
-- Name: inspecciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones ALTER COLUMN id SET DEFAULT nextval('public.inspecciones_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: lecturas id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas ALTER COLUMN id SET DEFAULT nextval('public.lecturas_id_seq'::regclass);


--
-- Name: libros id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libros ALTER COLUMN id SET DEFAULT nextval('public.libros_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: permisos id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permisos ALTER COLUMN id SET DEFAULT nextval('public.permisos_id_seq'::regclass);


--
-- Name: reglas_sancion id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reglas_sancion ALTER COLUMN id SET DEFAULT nextval('public.reglas_sancion_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: sanciones id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones ALTER COLUMN id SET DEFAULT nextval('public.sanciones_id_seq'::regclass);


--
-- Name: usuarios id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios ALTER COLUMN id SET DEFAULT nextval('public.usuarios_id_seq'::regclass);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: autor_libro autor_libro_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.autor_libro
    ADD CONSTRAINT autor_libro_pkey PRIMARY KEY (libro_id, autor_id);


--
-- Name: autores autores_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.autores
    ADD CONSTRAINT autores_pkey PRIMARY KEY (id);


--
-- Name: cache_locks cache_locks_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache_locks
    ADD CONSTRAINT cache_locks_pkey PRIMARY KEY (key);


--
-- Name: cache cache_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.cache
    ADD CONSTRAINT cache_pkey PRIMARY KEY (key);


--
-- Name: categorias_libro categorias_libro_nombre_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categorias_libro
    ADD CONSTRAINT categorias_libro_nombre_unique UNIQUE (nombre);


--
-- Name: categorias_libro categorias_libro_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.categorias_libro
    ADD CONSTRAINT categorias_libro_pkey PRIMARY KEY (id);


--
-- Name: colecciones_libro colecciones_libro_nombre_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.colecciones_libro
    ADD CONSTRAINT colecciones_libro_nombre_unique UNIQUE (nombre);


--
-- Name: colecciones_libro colecciones_libro_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.colecciones_libro
    ADD CONSTRAINT colecciones_libro_pkey PRIMARY KEY (id);


--
-- Name: donaciones donaciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donaciones
    ADD CONSTRAINT donaciones_pkey PRIMARY KEY (id);


--
-- Name: donantes donantes_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donantes
    ADD CONSTRAINT donantes_pkey PRIMARY KEY (id);


--
-- Name: ejemplares ejemplares_codigo_barras_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplares
    ADD CONSTRAINT ejemplares_codigo_barras_unique UNIQUE (codigo_barras);


--
-- Name: ejemplares ejemplares_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplares
    ADD CONSTRAINT ejemplares_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_pkey PRIMARY KEY (id);


--
-- Name: failed_jobs failed_jobs_uuid_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs
    ADD CONSTRAINT failed_jobs_uuid_unique UNIQUE (uuid);


--
-- Name: incidencias incidencias_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_pkey PRIMARY KEY (id);


--
-- Name: inspecciones inspecciones_corrige_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones
    ADD CONSTRAINT inspecciones_corrige_unique UNIQUE (corrige_inspeccion_id);


--
-- Name: inspecciones inspecciones_id_lectura_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones
    ADD CONSTRAINT inspecciones_id_lectura_unique UNIQUE (id, lectura_id);


--
-- Name: inspecciones inspecciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones
    ADD CONSTRAINT inspecciones_pkey PRIMARY KEY (id);


--
-- Name: job_batches job_batches_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.job_batches
    ADD CONSTRAINT job_batches_pkey PRIMARY KEY (id);


--
-- Name: jobs jobs_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs
    ADD CONSTRAINT jobs_pkey PRIMARY KEY (id);


--
-- Name: lecturas lecturas_id_ejemplar_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_id_ejemplar_unique UNIQUE (id, ejemplar_id);


--
-- Name: lecturas lecturas_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_pkey PRIMARY KEY (id);


--
-- Name: libro_categoria libro_categoria_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libro_categoria
    ADD CONSTRAINT libro_categoria_pkey PRIMARY KEY (libro_id, categoria_libro_id);


--
-- Name: libro_coleccion libro_coleccion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libro_coleccion
    ADD CONSTRAINT libro_coleccion_pkey PRIMARY KEY (libro_id, coleccion_libro_id);


--
-- Name: libros libros_isbn_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libros
    ADD CONSTRAINT libros_isbn_unique UNIQUE (isbn);


--
-- Name: libros libros_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libros
    ADD CONSTRAINT libros_pkey PRIMARY KEY (id);


--
-- Name: migrations migrations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations
    ADD CONSTRAINT migrations_pkey PRIMARY KEY (id);


--
-- Name: password_reset_tokens password_reset_tokens_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.password_reset_tokens
    ADD CONSTRAINT password_reset_tokens_pkey PRIMARY KEY (email);


--
-- Name: permisos permisos_codigo_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permisos
    ADD CONSTRAINT permisos_codigo_unique UNIQUE (codigo);


--
-- Name: permisos permisos_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permisos
    ADD CONSTRAINT permisos_pkey PRIMARY KEY (id);


--
-- Name: regla_sancion_permiso regla_sancion_permiso_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.regla_sancion_permiso
    ADD CONSTRAINT regla_sancion_permiso_pkey PRIMARY KEY (regla_sancion_id, permiso_id);


--
-- Name: reglas_sancion reglas_sancion_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.reglas_sancion
    ADD CONSTRAINT reglas_sancion_pkey PRIMARY KEY (id);


--
-- Name: rol_permiso rol_permiso_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_permiso
    ADD CONSTRAINT rol_permiso_pkey PRIMARY KEY (rol_id, permiso_id);


--
-- Name: roles roles_nombre_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_nombre_unique UNIQUE (nombre);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: sancion_permiso sancion_permiso_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sancion_permiso
    ADD CONSTRAINT sancion_permiso_pkey PRIMARY KEY (sancion_id, permiso_id);


--
-- Name: sanciones sanciones_incidencia_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones
    ADD CONSTRAINT sanciones_incidencia_id_unique UNIQUE (incidencia_id);


--
-- Name: sanciones sanciones_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones
    ADD CONSTRAINT sanciones_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: usuarios usuarios_cedula_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_cedula_unique UNIQUE (cedula);


--
-- Name: usuarios usuarios_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_email_unique UNIQUE (email);


--
-- Name: usuarios usuarios_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_pkey PRIMARY KEY (id);


--
-- Name: activity_log_log_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX activity_log_log_name_index ON public.activity_log USING btree (log_name);


--
-- Name: cache_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_expiration_index ON public.cache USING btree (expiration);


--
-- Name: cache_locks_expiration_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX cache_locks_expiration_index ON public.cache_locks USING btree (expiration);


--
-- Name: causer; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX causer ON public.activity_log USING btree (causer_type, causer_id);


--
-- Name: donaciones_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX donaciones_estado_index ON public.donaciones USING btree (estado);


--
-- Name: donaciones_recibida_en_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX donaciones_recibida_en_index ON public.donaciones USING btree (recibida_en);


--
-- Name: donaciones_tipo_donacion_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX donaciones_tipo_donacion_index ON public.donaciones USING btree (tipo_donacion);


--
-- Name: ejemplares_donacion_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ejemplares_donacion_id_index ON public.ejemplares USING btree (donacion_id);


--
-- Name: ejemplares_libro_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX ejemplares_libro_id_index ON public.ejemplares USING btree (libro_id);


--
-- Name: incidencias_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX incidencias_estado_index ON public.incidencias USING btree (estado);


--
-- Name: incidencias_lector_id_ocurrida_en_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX incidencias_lector_id_ocurrida_en_index ON public.incidencias USING btree (lector_id, ocurrida_en);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: lecturas_ejemplar_activo; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX lecturas_ejemplar_activo ON public.lecturas USING btree (ejemplar_id) WHERE (finalizada_en IS NULL);


--
-- Name: lecturas_finalizada_en_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX lecturas_finalizada_en_index ON public.lecturas USING btree (finalizada_en);


--
-- Name: lecturas_lector_activa; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX lecturas_lector_activa ON public.lecturas USING btree (lector_id) WHERE (finalizada_en IS NULL);


--
-- Name: reglas_sancion_activa_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reglas_sancion_activa_index ON public.reglas_sancion USING btree (activa);


--
-- Name: reglas_sancion_gravedad_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reglas_sancion_gravedad_index ON public.reglas_sancion USING btree (gravedad);


--
-- Name: reglas_sancion_tipo_medida_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX reglas_sancion_tipo_medida_index ON public.reglas_sancion USING btree (tipo_medida);


--
-- Name: sanciones_estado_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanciones_estado_index ON public.sanciones USING btree (estado);


--
-- Name: sanciones_vence_en_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanciones_vence_en_index ON public.sanciones USING btree (vence_en);


--
-- Name: sessions_last_activity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);


--
-- Name: sessions_user_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);


--
-- Name: subject; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX subject ON public.activity_log USING btree (subject_type, subject_id);


--
-- Name: usuarios_rol_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX usuarios_rol_id_index ON public.usuarios USING btree (rol_id);


--
-- Name: autor_libro autor_libro_autor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.autor_libro
    ADD CONSTRAINT autor_libro_autor_id_foreign FOREIGN KEY (autor_id) REFERENCES public.autores(id) ON DELETE CASCADE;


--
-- Name: autor_libro autor_libro_libro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.autor_libro
    ADD CONSTRAINT autor_libro_libro_id_foreign FOREIGN KEY (libro_id) REFERENCES public.libros(id) ON DELETE CASCADE;


--
-- Name: donaciones donaciones_decidido_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donaciones
    ADD CONSTRAINT donaciones_decidido_por_id_foreign FOREIGN KEY (decidido_por_id) REFERENCES public.usuarios(id) ON DELETE SET NULL;


--
-- Name: donaciones donaciones_donante_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donaciones
    ADD CONSTRAINT donaciones_donante_id_foreign FOREIGN KEY (donante_id) REFERENCES public.donantes(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: donaciones donaciones_registrado_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donaciones
    ADD CONSTRAINT donaciones_registrado_por_id_foreign FOREIGN KEY (registrado_por_id) REFERENCES public.usuarios(id);


--
-- Name: ejemplares ejemplares_donacion_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplares
    ADD CONSTRAINT ejemplares_donacion_id_foreign FOREIGN KEY (donacion_id) REFERENCES public.donaciones(id) ON DELETE SET NULL;


--
-- Name: ejemplares ejemplares_libro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.ejemplares
    ADD CONSTRAINT ejemplares_libro_id_foreign FOREIGN KEY (libro_id) REFERENCES public.libros(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: incidencias incidencias_ejemplar_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_ejemplar_id_foreign FOREIGN KEY (ejemplar_id) REFERENCES public.ejemplares(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidencias incidencias_lector_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_lector_id_foreign FOREIGN KEY (lector_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidencias incidencias_lectura_ejemplar_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_lectura_ejemplar_foreign FOREIGN KEY (lectura_id, ejemplar_id) REFERENCES public.lecturas(id, ejemplar_id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidencias incidencias_lectura_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_lectura_id_foreign FOREIGN KEY (lectura_id) REFERENCES public.lecturas(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidencias incidencias_registrado_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidencias
    ADD CONSTRAINT incidencias_registrado_por_id_foreign FOREIGN KEY (registrado_por_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: inspecciones inspecciones_corrige_lectura_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones
    ADD CONSTRAINT inspecciones_corrige_lectura_foreign FOREIGN KEY (corrige_inspeccion_id, lectura_id) REFERENCES public.inspecciones(id, lectura_id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: inspecciones inspecciones_inspeccionado_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones
    ADD CONSTRAINT inspecciones_inspeccionado_por_id_foreign FOREIGN KEY (inspeccionado_por_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: inspecciones inspecciones_lectura_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspecciones
    ADD CONSTRAINT inspecciones_lectura_id_foreign FOREIGN KEY (lectura_id) REFERENCES public.lecturas(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: lecturas lecturas_ejemplar_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_ejemplar_id_foreign FOREIGN KEY (ejemplar_id) REFERENCES public.ejemplares(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: lecturas lecturas_lector_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_lector_id_foreign FOREIGN KEY (lector_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: lecturas lecturas_registrado_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.lecturas
    ADD CONSTRAINT lecturas_registrado_por_id_foreign FOREIGN KEY (registrado_por_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: libro_categoria libro_categoria_categoria_libro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libro_categoria
    ADD CONSTRAINT libro_categoria_categoria_libro_id_foreign FOREIGN KEY (categoria_libro_id) REFERENCES public.categorias_libro(id) ON DELETE CASCADE;


--
-- Name: libro_categoria libro_categoria_libro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libro_categoria
    ADD CONSTRAINT libro_categoria_libro_id_foreign FOREIGN KEY (libro_id) REFERENCES public.libros(id) ON DELETE CASCADE;


--
-- Name: libro_coleccion libro_coleccion_coleccion_libro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libro_coleccion
    ADD CONSTRAINT libro_coleccion_coleccion_libro_id_foreign FOREIGN KEY (coleccion_libro_id) REFERENCES public.colecciones_libro(id) ON DELETE CASCADE;


--
-- Name: libro_coleccion libro_coleccion_libro_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.libro_coleccion
    ADD CONSTRAINT libro_coleccion_libro_id_foreign FOREIGN KEY (libro_id) REFERENCES public.libros(id) ON DELETE CASCADE;


--
-- Name: regla_sancion_permiso regla_sancion_permiso_permiso_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.regla_sancion_permiso
    ADD CONSTRAINT regla_sancion_permiso_permiso_id_foreign FOREIGN KEY (permiso_id) REFERENCES public.permisos(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: regla_sancion_permiso regla_sancion_permiso_regla_sancion_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.regla_sancion_permiso
    ADD CONSTRAINT regla_sancion_permiso_regla_sancion_id_foreign FOREIGN KEY (regla_sancion_id) REFERENCES public.reglas_sancion(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: rol_permiso rol_permiso_permiso_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_permiso
    ADD CONSTRAINT rol_permiso_permiso_id_foreign FOREIGN KEY (permiso_id) REFERENCES public.permisos(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: rol_permiso rol_permiso_rol_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.rol_permiso
    ADD CONSTRAINT rol_permiso_rol_id_foreign FOREIGN KEY (rol_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sancion_permiso sancion_permiso_permiso_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sancion_permiso
    ADD CONSTRAINT sancion_permiso_permiso_id_foreign FOREIGN KEY (permiso_id) REFERENCES public.permisos(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sancion_permiso sancion_permiso_sancion_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sancion_permiso
    ADD CONSTRAINT sancion_permiso_sancion_id_foreign FOREIGN KEY (sancion_id) REFERENCES public.sanciones(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sanciones sanciones_cerrado_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones
    ADD CONSTRAINT sanciones_cerrado_por_id_foreign FOREIGN KEY (cerrado_por_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: sanciones sanciones_decidido_por_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones
    ADD CONSTRAINT sanciones_decidido_por_id_foreign FOREIGN KEY (decidido_por_id) REFERENCES public.usuarios(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: sanciones sanciones_incidencia_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones
    ADD CONSTRAINT sanciones_incidencia_id_foreign FOREIGN KEY (incidencia_id) REFERENCES public.incidencias(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: sanciones sanciones_regla_sancion_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanciones
    ADD CONSTRAINT sanciones_regla_sancion_id_foreign FOREIGN KEY (regla_sancion_id) REFERENCES public.reglas_sancion(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: usuarios usuarios_rol_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.usuarios
    ADD CONSTRAINT usuarios_rol_id_foreign FOREIGN KEY (rol_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--
