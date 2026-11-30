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
-- Name: author_book; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.author_book (
    book_id bigint NOT NULL,
    author_id bigint NOT NULL
);


--
-- Name: authors; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.authors (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone
);


--
-- Name: authors_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.authors_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: authors_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.authors_id_seq OWNED BY public.authors.id;


--
-- Name: book_book_collection; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.book_book_collection (
    book_id bigint NOT NULL,
    book_collection_id bigint NOT NULL
);


--
-- Name: book_categories; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.book_categories (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    description character varying(255)
);


--
-- Name: book_categories_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.book_categories_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: book_categories_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.book_categories_id_seq OWNED BY public.book_categories.id;


--
-- Name: book_category_book; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.book_category_book (
    book_id bigint NOT NULL,
    book_category_id bigint NOT NULL
);


--
-- Name: book_collections; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.book_collections (
    id bigint NOT NULL,
    name character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    description character varying(255)
);


--
-- Name: book_collections_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.book_collections_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: book_collections_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.book_collections_id_seq OWNED BY public.book_collections.id;


--
-- Name: book_copies; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.book_copies (
    id bigint NOT NULL,
    book_id bigint NOT NULL,
    barcode character varying(255) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    is_restricted boolean DEFAULT false NOT NULL,
    operational_status character varying(10) DEFAULT 'ACTIVO'::character varying NOT NULL,
    donation_id bigint,
    CONSTRAINT book_copies_operational_status_check CHECK (((operational_status)::text = ANY ((ARRAY['ACTIVO'::character varying, 'PERDIDO'::character varying, 'DE_BAJA'::character varying])::text[])))
);


--
-- Name: book_copies_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.book_copies_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: book_copies_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.book_copies_id_seq OWNED BY public.book_copies.id;


--
-- Name: books; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.books (
    id bigint NOT NULL,
    title character varying(255) NOT NULL,
    isbn character varying(13),
    observations text,
    imagen_portada character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    edition character varying(60),
    publication_city character varying(100),
    publisher character varying(150),
    publication_year smallint,
    page_count integer,
    volume character varying(30),
    dewey_cutter character varying(40)
);


--
-- Name: books_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.books_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: books_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.books_id_seq OWNED BY public.books.id;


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
-- Name: donations; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.donations (
    id bigint NOT NULL,
    donor_id bigint NOT NULL,
    registered_by_user_id bigint NOT NULL,
    donation_type character varying(14) NOT NULL,
    received_at timestamp(0) with time zone NOT NULL,
    description text NOT NULL,
    observations text,
    amount numeric(14,2),
    currency character varying(10),
    status character varying(10) DEFAULT 'RECIBIDA'::character varying NOT NULL,
    decided_by_user_id bigint,
    decided_at timestamp(0) with time zone,
    decision_observations text,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT donations_amount_check CHECK (((((donation_type)::text = 'MONETARIA'::text) AND (amount IS NOT NULL) AND (amount > (0)::numeric) AND (currency IS NOT NULL)) OR (((donation_type)::text <> 'MONETARIA'::text) AND (amount IS NULL) AND (currency IS NULL)))),
    CONSTRAINT donations_currency_check CHECK (((currency IS NULL) OR ((currency)::text = ANY ((ARRAY['BOLIVARES'::character varying, 'DOLARES'::character varying, 'EUROS'::character varying])::text[])))),
    CONSTRAINT donations_status_check CHECK (((status)::text = ANY ((ARRAY['RECIBIDA'::character varying, 'ACEPTADA'::character varying, 'RECHAZADA'::character varying])::text[]))),
    CONSTRAINT donations_type_check CHECK (((donation_type)::text = ANY ((ARRAY['BIBLIOGRAFICA'::character varying, 'ARTICULOS'::character varying, 'MONETARIA'::character varying])::text[])))
);


--
-- Name: donations_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.donations_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: donations_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.donations_id_seq OWNED BY public.donations.id;


--
-- Name: donors; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.donors (
    id bigint NOT NULL,
    name character varying(200) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    donor_type character varying(16) NOT NULL,
    phone character varying(30),
    email character varying(255),
    CONSTRAINT donors_donor_type_check CHECK (((donor_type)::text = ANY ((ARRAY['PERSONA_NATURAL'::character varying, 'PERSONA_JURIDICA'::character varying])::text[])))
);


--
-- Name: donors_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.donors_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: donors_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.donors_id_seq OWNED BY public.donors.id;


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
-- Name: incidents; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.incidents (
    id bigint NOT NULL,
    reader_user_id bigint NOT NULL,
    registered_by_user_id bigint NOT NULL,
    occurred_at timestamp(0) with time zone NOT NULL,
    description text NOT NULL,
    observations text,
    reading_id bigint,
    book_copy_id bigint,
    status character varying(12) DEFAULT 'PENDIENTE'::character varying NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT incidents_status_check CHECK (((status)::text = ANY ((ARRAY['PENDIENTE'::character varying, 'SANCIONADA'::character varying, 'SIN_SANCION'::character varying])::text[])))
);


--
-- Name: incidents_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.incidents_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: incidents_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.incidents_id_seq OWNED BY public.incidents.id;


--
-- Name: inspections; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.inspections (
    id bigint NOT NULL,
    reading_id bigint NOT NULL,
    inspected_by_user_id bigint NOT NULL,
    inspected_at timestamp(0) with time zone NOT NULL,
    result character varying(20) NOT NULL,
    observations text,
    corrects_inspection_id bigint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT inspections_result_check CHECK (((result)::text = ANY ((ARRAY['BUENAS_CONDICIONES'::character varying, 'CON_DAÑOS'::character varying])::text[])))
);


--
-- Name: inspections_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.inspections_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: inspections_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.inspections_id_seq OWNED BY public.inspections.id;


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
-- Name: permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.permissions (
    id bigint NOT NULL,
    name character varying(60) NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    description character varying(255)
);


--
-- Name: permissions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.permissions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: permissions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.permissions_id_seq OWNED BY public.permissions.id;


--
-- Name: readings; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.readings (
    id bigint NOT NULL,
    reader_user_id bigint NOT NULL,
    book_copy_id bigint NOT NULL,
    registered_by_user_id bigint NOT NULL,
    started_at timestamp(0) with time zone NOT NULL,
    finalized_at timestamp(0) with time zone,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone
);


--
-- Name: readings_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.readings_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: readings_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.readings_id_seq OWNED BY public.readings.id;


--
-- Name: role_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.role_permissions (
    role_id bigint NOT NULL,
    permission_id bigint NOT NULL
);


--
-- Name: roles; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.roles (
    id bigint NOT NULL,
    name character varying(30) NOT NULL,
    description character varying(255),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    deleted_at timestamp(0) without time zone,
    CONSTRAINT roles_name_check CHECK (((name)::text = ANY ((ARRAY['lector'::character varying, 'bibliotecario'::character varying, 'director'::character varying])::text[])))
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
-- Name: sanction_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sanction_permissions (
    sanction_id bigint NOT NULL,
    permission_id bigint NOT NULL
);


--
-- Name: sanction_rule_permissions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sanction_rule_permissions (
    sanction_rule_id bigint NOT NULL,
    permission_id bigint NOT NULL
);


--
-- Name: sanction_rules; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sanction_rules (
    id bigint NOT NULL,
    conduct character varying(255) NOT NULL,
    severity character varying(5) NOT NULL,
    measure_type character varying(25) NOT NULL,
    duration_days smallint,
    is_active boolean DEFAULT true NOT NULL,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT sanction_rules_duration_check CHECK (((((measure_type)::text = 'SUSPENSION_TEMPORAL'::text) AND (duration_days IS NOT NULL) AND (duration_days > 0)) OR (((measure_type)::text <> 'SUSPENSION_TEMPORAL'::text) AND (duration_days IS NULL)))),
    CONSTRAINT sanction_rules_measure_type_check CHECK (((measure_type)::text = ANY ((ARRAY['AMONESTACION'::character varying, 'SUSPENSION_TEMPORAL'::character varying, 'REPOSICION_EJEMPLAR'::character varying, 'BLOQUEO_DEFINITIVO'::character varying])::text[]))),
    CONSTRAINT sanction_rules_severity_check CHECK (((severity)::text = ANY ((ARRAY['BAJO'::character varying, 'MEDIO'::character varying, 'ALTO'::character varying])::text[])))
);


--
-- Name: sanction_rules_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sanction_rules_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sanction_rules_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sanction_rules_id_seq OWNED BY public.sanction_rules.id;


--
-- Name: sanctions; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.sanctions (
    id bigint NOT NULL,
    incident_id bigint NOT NULL,
    sanction_rule_id bigint NOT NULL,
    decided_by_user_id bigint NOT NULL,
    applied_at timestamp(0) with time zone NOT NULL,
    status character varying(10) DEFAULT 'VIGENTE'::character varying NOT NULL,
    expires_at timestamp(0) with time zone,
    closed_at timestamp(0) with time zone,
    closed_by_user_id bigint,
    conduct_snapshot character varying(255) NOT NULL,
    severity_snapshot character varying(5) NOT NULL,
    measure_snapshot character varying(25) NOT NULL,
    duration_days_snapshot smallint,
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    CONSTRAINT sanctions_closure_check CHECK ((((status)::text = 'VIGENTE'::text) OR (((measure_snapshot)::text = 'SUSPENSION_TEMPORAL'::text) AND (closed_at IS NULL) AND (closed_by_user_id IS NULL)) OR ((closed_at IS NOT NULL) AND (closed_by_user_id IS NOT NULL)))),
    CONSTRAINT sanctions_expires_check CHECK ((((measure_snapshot)::text = 'SUSPENSION_TEMPORAL'::text) OR (expires_at IS NULL))),
    CONSTRAINT sanctions_status_check CHECK (((status)::text = ANY ((ARRAY['VIGENTE'::character varying, 'LEVANTADA'::character varying, 'CUMPLIDA'::character varying])::text[])))
);


--
-- Name: sanctions_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.sanctions_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: sanctions_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.sanctions_id_seq OWNED BY public.sanctions.id;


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
-- Name: users; Type: TABLE; Schema: public; Owner: -
--

CREATE TABLE public.users (
    id bigint NOT NULL,
    first_name character varying(255) NOT NULL,
    email character varying(255) NOT NULL,
    email_verified_at timestamp(0) without time zone,
    password character varying(255) NOT NULL,
    remember_token character varying(100),
    created_at timestamp(0) without time zone,
    updated_at timestamp(0) without time zone,
    identification_number character varying(20) NOT NULL,
    role_id bigint NOT NULL,
    middle_name character varying(255),
    first_surname character varying(255) NOT NULL,
    second_surname character varying(255),
    deleted_at timestamp(0) without time zone,
    status character varying(15) DEFAULT 'ACTIVA'::character varying NOT NULL,
    CONSTRAINT users_status_check CHECK (((status)::text = ANY ((ARRAY['ACTIVA'::character varying, 'DESHABILITADA'::character varying])::text[])))
);


--
-- Name: users_id_seq; Type: SEQUENCE; Schema: public; Owner: -
--

CREATE SEQUENCE public.users_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;


--
-- Name: users_id_seq; Type: SEQUENCE OWNED BY; Schema: public; Owner: -
--

ALTER SEQUENCE public.users_id_seq OWNED BY public.users.id;


--
-- Name: v_active_restrictions; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_active_restrictions AS
 SELECT incidents.reader_user_id,
    sanctions.id AS sanction_id,
    sanction_permissions.permission_id,
    permissions.name AS permission_name
   FROM (((public.sanctions
     JOIN public.incidents ON ((incidents.id = sanctions.incident_id)))
     JOIN public.sanction_permissions ON ((sanction_permissions.sanction_id = sanctions.id)))
     JOIN public.permissions ON ((permissions.id = sanction_permissions.permission_id)))
  WHERE ((sanctions.status)::text = 'VIGENTE'::text);


--
-- Name: v_book_copy_status; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_book_copy_status AS
 SELECT bc.id AS book_copy_id,
    insp.result AS physical_condition,
    (act.id IS NOT NULL) AS has_active_reading,
    (((bc.operational_status)::text = 'ACTIVO'::text) AND (act.id IS NULL) AND ((insp.result IS NULL) OR ((insp.result)::text = 'BUENAS_CONDICIONES'::text))) AS is_available
   FROM ((public.book_copies bc
     LEFT JOIN LATERAL ( SELECT i.result
           FROM (public.inspections i
             JOIN public.readings r ON ((r.id = i.reading_id)))
          WHERE ((r.book_copy_id = bc.id) AND (NOT (EXISTS ( SELECT 1
                   FROM public.inspections c
                  WHERE (c.corrects_inspection_id = i.id)))))
          ORDER BY i.inspected_at DESC, i.id DESC
         LIMIT 1) insp ON (true))
     LEFT JOIN LATERAL ( SELECT r.id
           FROM public.readings r
          WHERE ((r.book_copy_id = bc.id) AND (r.finalized_at IS NULL))
         LIMIT 1) act ON (true));


--
-- Name: v_valid_inspections; Type: VIEW; Schema: public; Owner: -
--

CREATE VIEW public.v_valid_inspections AS
 SELECT id,
    reading_id,
    inspected_by_user_id,
    inspected_at,
    result,
    observations,
    corrects_inspection_id,
    created_at,
    updated_at
   FROM public.inspections i
  WHERE (NOT (EXISTS ( SELECT 1
           FROM public.inspections c
          WHERE (c.corrects_inspection_id = i.id))));


--
-- Name: activity_log id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log ALTER COLUMN id SET DEFAULT nextval('public.activity_log_id_seq'::regclass);


--
-- Name: authors id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authors ALTER COLUMN id SET DEFAULT nextval('public.authors_id_seq'::regclass);


--
-- Name: book_categories id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_categories ALTER COLUMN id SET DEFAULT nextval('public.book_categories_id_seq'::regclass);


--
-- Name: book_collections id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_collections ALTER COLUMN id SET DEFAULT nextval('public.book_collections_id_seq'::regclass);


--
-- Name: book_copies id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_copies ALTER COLUMN id SET DEFAULT nextval('public.book_copies_id_seq'::regclass);


--
-- Name: books id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.books ALTER COLUMN id SET DEFAULT nextval('public.books_id_seq'::regclass);


--
-- Name: donations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donations ALTER COLUMN id SET DEFAULT nextval('public.donations_id_seq'::regclass);


--
-- Name: donors id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donors ALTER COLUMN id SET DEFAULT nextval('public.donors_id_seq'::regclass);


--
-- Name: failed_jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.failed_jobs ALTER COLUMN id SET DEFAULT nextval('public.failed_jobs_id_seq'::regclass);


--
-- Name: incidents id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents ALTER COLUMN id SET DEFAULT nextval('public.incidents_id_seq'::regclass);


--
-- Name: inspections id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections ALTER COLUMN id SET DEFAULT nextval('public.inspections_id_seq'::regclass);


--
-- Name: jobs id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.jobs ALTER COLUMN id SET DEFAULT nextval('public.jobs_id_seq'::regclass);


--
-- Name: migrations id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.migrations ALTER COLUMN id SET DEFAULT nextval('public.migrations_id_seq'::regclass);


--
-- Name: permissions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions ALTER COLUMN id SET DEFAULT nextval('public.permissions_id_seq'::regclass);


--
-- Name: readings id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.readings ALTER COLUMN id SET DEFAULT nextval('public.readings_id_seq'::regclass);


--
-- Name: roles id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles ALTER COLUMN id SET DEFAULT nextval('public.roles_id_seq'::regclass);


--
-- Name: sanction_rules id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_rules ALTER COLUMN id SET DEFAULT nextval('public.sanction_rules_id_seq'::regclass);


--
-- Name: sanctions id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions ALTER COLUMN id SET DEFAULT nextval('public.sanctions_id_seq'::regclass);


--
-- Name: users id; Type: DEFAULT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users ALTER COLUMN id SET DEFAULT nextval('public.users_id_seq'::regclass);


--
-- Name: activity_log activity_log_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.activity_log
    ADD CONSTRAINT activity_log_pkey PRIMARY KEY (id);


--
-- Name: author_book author_book_v2_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.author_book
    ADD CONSTRAINT author_book_v2_pkey PRIMARY KEY (book_id, author_id);


--
-- Name: authors authors_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.authors
    ADD CONSTRAINT authors_pkey PRIMARY KEY (id);


--
-- Name: book_book_collection book_book_collection_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_book_collection
    ADD CONSTRAINT book_book_collection_pkey PRIMARY KEY (book_id, book_collection_id);


--
-- Name: book_categories book_categories_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_categories
    ADD CONSTRAINT book_categories_name_unique UNIQUE (name);


--
-- Name: book_categories book_categories_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_categories
    ADD CONSTRAINT book_categories_pkey PRIMARY KEY (id);


--
-- Name: book_category_book book_category_book_v2_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_category_book
    ADD CONSTRAINT book_category_book_v2_pkey PRIMARY KEY (book_id, book_category_id);


--
-- Name: book_collections book_collections_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_collections
    ADD CONSTRAINT book_collections_name_unique UNIQUE (name);


--
-- Name: book_collections book_collections_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_collections
    ADD CONSTRAINT book_collections_pkey PRIMARY KEY (id);


--
-- Name: book_copies book_copies_barcode_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_copies
    ADD CONSTRAINT book_copies_barcode_unique UNIQUE (barcode);


--
-- Name: book_copies book_copies_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_copies
    ADD CONSTRAINT book_copies_pkey PRIMARY KEY (id);


--
-- Name: books books_isbn_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.books
    ADD CONSTRAINT books_isbn_unique UNIQUE (isbn);


--
-- Name: books books_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.books
    ADD CONSTRAINT books_pkey PRIMARY KEY (id);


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
-- Name: donations donations_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donations
    ADD CONSTRAINT donations_pkey PRIMARY KEY (id);


--
-- Name: donors donors_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donors
    ADD CONSTRAINT donors_pkey PRIMARY KEY (id);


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
-- Name: incidents incidents_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents
    ADD CONSTRAINT incidents_pkey PRIMARY KEY (id);


--
-- Name: inspections inspections_corrects_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections
    ADD CONSTRAINT inspections_corrects_unique UNIQUE (corrects_inspection_id);


--
-- Name: inspections inspections_id_reading_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections
    ADD CONSTRAINT inspections_id_reading_unique UNIQUE (id, reading_id);


--
-- Name: inspections inspections_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections
    ADD CONSTRAINT inspections_pkey PRIMARY KEY (id);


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
-- Name: permissions permissions_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_name_unique UNIQUE (name);


--
-- Name: permissions permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.permissions
    ADD CONSTRAINT permissions_pkey PRIMARY KEY (id);


--
-- Name: readings readings_id_book_copy_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.readings
    ADD CONSTRAINT readings_id_book_copy_unique UNIQUE (id, book_copy_id);


--
-- Name: readings readings_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.readings
    ADD CONSTRAINT readings_pkey PRIMARY KEY (id);


--
-- Name: role_permissions role_permissions_new_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT role_permissions_new_pkey PRIMARY KEY (role_id, permission_id);


--
-- Name: roles roles_name_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_name_unique UNIQUE (name);


--
-- Name: roles roles_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);


--
-- Name: sanction_permissions sanction_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_permissions
    ADD CONSTRAINT sanction_permissions_pkey PRIMARY KEY (sanction_id, permission_id);


--
-- Name: sanction_rule_permissions sanction_rule_permissions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_rule_permissions
    ADD CONSTRAINT sanction_rule_permissions_pkey PRIMARY KEY (sanction_rule_id, permission_id);


--
-- Name: sanction_rules sanction_rules_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_rules
    ADD CONSTRAINT sanction_rules_pkey PRIMARY KEY (id);


--
-- Name: sanctions sanctions_incident_id_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions
    ADD CONSTRAINT sanctions_incident_id_unique UNIQUE (incident_id);


--
-- Name: sanctions sanctions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions
    ADD CONSTRAINT sanctions_pkey PRIMARY KEY (id);


--
-- Name: sessions sessions_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sessions
    ADD CONSTRAINT sessions_pkey PRIMARY KEY (id);


--
-- Name: users users_cedula_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_cedula_unique UNIQUE (identification_number);


--
-- Name: users users_email_unique; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_email_unique UNIQUE (email);


--
-- Name: users users_pkey; Type: CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);


--
-- Name: activity_log_log_name_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX activity_log_log_name_index ON public.activity_log USING btree (log_name);


--
-- Name: book_copies_donation_id_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX book_copies_donation_id_index ON public.book_copies USING btree (donation_id);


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
-- Name: copies_book_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX copies_book_id_idx ON public.book_copies USING btree (book_id);


--
-- Name: donations_donation_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX donations_donation_type_index ON public.donations USING btree (donation_type);


--
-- Name: donations_received_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX donations_received_at_index ON public.donations USING btree (received_at);


--
-- Name: donations_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX donations_status_index ON public.donations USING btree (status);


--
-- Name: incidents_reader_user_id_occurred_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX incidents_reader_user_id_occurred_at_index ON public.incidents USING btree (reader_user_id, occurred_at);


--
-- Name: incidents_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX incidents_status_index ON public.incidents USING btree (status);


--
-- Name: jobs_queue_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);


--
-- Name: readings_active_copy; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX readings_active_copy ON public.readings USING btree (book_copy_id) WHERE (finalized_at IS NULL);


--
-- Name: readings_active_reader; Type: INDEX; Schema: public; Owner: -
--

CREATE UNIQUE INDEX readings_active_reader ON public.readings USING btree (reader_user_id) WHERE (finalized_at IS NULL);


--
-- Name: readings_finalized_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX readings_finalized_at_index ON public.readings USING btree (finalized_at);


--
-- Name: sanction_rules_is_active_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanction_rules_is_active_index ON public.sanction_rules USING btree (is_active);


--
-- Name: sanction_rules_measure_type_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanction_rules_measure_type_index ON public.sanction_rules USING btree (measure_type);


--
-- Name: sanction_rules_severity_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanction_rules_severity_index ON public.sanction_rules USING btree (severity);


--
-- Name: sanctions_expires_at_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanctions_expires_at_index ON public.sanctions USING btree (expires_at);


--
-- Name: sanctions_status_index; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX sanctions_status_index ON public.sanctions USING btree (status);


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
-- Name: users_role_id_idx; Type: INDEX; Schema: public; Owner: -
--

CREATE INDEX users_role_id_idx ON public.users USING btree (role_id);


--
-- Name: author_book author_book_author_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.author_book
    ADD CONSTRAINT author_book_author_id_foreign FOREIGN KEY (author_id) REFERENCES public.authors(id) ON DELETE CASCADE;


--
-- Name: author_book author_book_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.author_book
    ADD CONSTRAINT author_book_book_id_foreign FOREIGN KEY (book_id) REFERENCES public.books(id) ON DELETE CASCADE;


--
-- Name: book_book_collection book_book_collection_book_collection_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_book_collection
    ADD CONSTRAINT book_book_collection_book_collection_id_foreign FOREIGN KEY (book_collection_id) REFERENCES public.book_collections(id) ON DELETE CASCADE;


--
-- Name: book_book_collection book_book_collection_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_book_collection
    ADD CONSTRAINT book_book_collection_book_id_foreign FOREIGN KEY (book_id) REFERENCES public.books(id) ON DELETE CASCADE;


--
-- Name: book_category_book book_category_book_book_category_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_category_book
    ADD CONSTRAINT book_category_book_book_category_id_foreign FOREIGN KEY (book_category_id) REFERENCES public.book_categories(id) ON DELETE CASCADE;


--
-- Name: book_category_book book_category_book_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_category_book
    ADD CONSTRAINT book_category_book_book_id_foreign FOREIGN KEY (book_id) REFERENCES public.books(id) ON DELETE CASCADE;


--
-- Name: book_copies book_copies_book_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_copies
    ADD CONSTRAINT book_copies_book_id_foreign FOREIGN KEY (book_id) REFERENCES public.books(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: book_copies book_copies_donation_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.book_copies
    ADD CONSTRAINT book_copies_donation_id_foreign FOREIGN KEY (donation_id) REFERENCES public.donations(id) ON DELETE SET NULL;


--
-- Name: donations donations_decided_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donations
    ADD CONSTRAINT donations_decided_by_user_id_foreign FOREIGN KEY (decided_by_user_id) REFERENCES public.users(id) ON DELETE SET NULL;


--
-- Name: donations donations_donor_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donations
    ADD CONSTRAINT donations_donor_id_foreign FOREIGN KEY (donor_id) REFERENCES public.donors(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- Name: donations donations_registered_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.donations
    ADD CONSTRAINT donations_registered_by_user_id_foreign FOREIGN KEY (registered_by_user_id) REFERENCES public.users(id);


--
-- Name: incidents incidents_book_copy_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents
    ADD CONSTRAINT incidents_book_copy_id_foreign FOREIGN KEY (book_copy_id) REFERENCES public.book_copies(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidents incidents_reader_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents
    ADD CONSTRAINT incidents_reader_user_id_foreign FOREIGN KEY (reader_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidents incidents_reading_copy_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents
    ADD CONSTRAINT incidents_reading_copy_foreign FOREIGN KEY (reading_id, book_copy_id) REFERENCES public.readings(id, book_copy_id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidents incidents_reading_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents
    ADD CONSTRAINT incidents_reading_id_foreign FOREIGN KEY (reading_id) REFERENCES public.readings(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: incidents incidents_registered_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.incidents
    ADD CONSTRAINT incidents_registered_by_user_id_foreign FOREIGN KEY (registered_by_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: inspections inspections_corrects_reading_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections
    ADD CONSTRAINT inspections_corrects_reading_foreign FOREIGN KEY (corrects_inspection_id, reading_id) REFERENCES public.inspections(id, reading_id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: inspections inspections_inspected_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections
    ADD CONSTRAINT inspections_inspected_by_user_id_foreign FOREIGN KEY (inspected_by_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: inspections inspections_reading_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.inspections
    ADD CONSTRAINT inspections_reading_id_foreign FOREIGN KEY (reading_id) REFERENCES public.readings(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: readings readings_book_copy_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.readings
    ADD CONSTRAINT readings_book_copy_id_foreign FOREIGN KEY (book_copy_id) REFERENCES public.book_copies(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: readings readings_reader_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.readings
    ADD CONSTRAINT readings_reader_user_id_foreign FOREIGN KEY (reader_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: readings readings_registered_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.readings
    ADD CONSTRAINT readings_registered_by_user_id_foreign FOREIGN KEY (registered_by_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: role_permissions role_permissions_new_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT role_permissions_new_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: role_permissions role_permissions_new_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.role_permissions
    ADD CONSTRAINT role_permissions_new_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sanction_permissions sanction_permissions_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_permissions
    ADD CONSTRAINT sanction_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sanction_permissions sanction_permissions_sanction_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_permissions
    ADD CONSTRAINT sanction_permissions_sanction_id_foreign FOREIGN KEY (sanction_id) REFERENCES public.sanctions(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sanction_rule_permissions sanction_rule_permissions_permission_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_rule_permissions
    ADD CONSTRAINT sanction_rule_permissions_permission_id_foreign FOREIGN KEY (permission_id) REFERENCES public.permissions(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sanction_rule_permissions sanction_rule_permissions_sanction_rule_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanction_rule_permissions
    ADD CONSTRAINT sanction_rule_permissions_sanction_rule_id_foreign FOREIGN KEY (sanction_rule_id) REFERENCES public.sanction_rules(id) ON UPDATE CASCADE ON DELETE CASCADE;


--
-- Name: sanctions sanctions_closed_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions
    ADD CONSTRAINT sanctions_closed_by_user_id_foreign FOREIGN KEY (closed_by_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: sanctions sanctions_decided_by_user_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions
    ADD CONSTRAINT sanctions_decided_by_user_id_foreign FOREIGN KEY (decided_by_user_id) REFERENCES public.users(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: sanctions sanctions_incident_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions
    ADD CONSTRAINT sanctions_incident_id_foreign FOREIGN KEY (incident_id) REFERENCES public.incidents(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: sanctions sanctions_sanction_rule_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.sanctions
    ADD CONSTRAINT sanctions_sanction_rule_id_foreign FOREIGN KEY (sanction_rule_id) REFERENCES public.sanction_rules(id) ON UPDATE RESTRICT ON DELETE RESTRICT;


--
-- Name: users users_role_id_foreign; Type: FK CONSTRAINT; Schema: public; Owner: -
--

ALTER TABLE ONLY public.users
    ADD CONSTRAINT users_role_id_foreign FOREIGN KEY (role_id) REFERENCES public.roles(id) ON UPDATE CASCADE ON DELETE RESTRICT;


--
-- PostgreSQL database dump complete
--


