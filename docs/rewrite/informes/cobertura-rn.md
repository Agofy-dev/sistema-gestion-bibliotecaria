# Cobertura de las 13 reglas de negocio (RN)

- **Fecha:** 2026-11-30
- **Rama:** `rewrite/f7-cierre`
- **Fuente:** [`normativa/RN.md`](../normativa/RN.md) v0.3
- **Comando:** `php artisan test --compact`

Cada regla queda demostrada por al menos un test automatizado. Los nombres
incluyen `rnNN` cuando el test nació para esa regla; los demás se listan por
comportamiento equivalente.

| RN | Regla | Test(s) que la demuestran | Estado |
|---|---|---|---|
| **RN-01** | Lectura exclusivamente en sala; sin préstamo circulante | `LegacyCirculationRemovalTest::test_legacy_tables_do_not_exist` · `::test_legacy_routes_return_not_found` · `ReadingServiceTest` (todo el flujo opera sobre `readings`) | ✅ |
| **RN-02** | Un único ejemplar activo por Lector | `BusinessRulesTest::test_rn02_a_reader_cannot_hold_two_active_readings` · `::test_rn02_a_copy_cannot_be_in_two_active_readings` · `::test_rn02_the_database_also_rejects_a_second_active_reading` · `ReadingServiceTest::test_a_reader_cannot_have_two_active_readings` · `::test_a_copy_cannot_have_two_active_readings` | ✅ |
| **RN-03** | Vigencia continua hasta la devolución definitiva | `BusinessRulesTest::test_rn03_an_active_reading_never_expires_with_time` · `ReadingTest::test_active_scope_returns_only_readings_without_finalized_at` | ✅ |
| **RN-04** | Devolución definitiva con inspección obligatoria | `BusinessRulesTest::test_rn04_finalizing_creates_the_inspection_and_seals_the_reading` · `::test_rn04_there_is_no_return_endpoint_without_inspection` · `InspectionServiceTest::test_a_failed_inspection_does_not_finalize_the_reading` | ✅ |
| **RN-05** | Clasificación de ejemplares restringidos/patrimoniales | `BusinessRulesTest::test_rn05_restricted_copies_are_explicitly_flagged_in_inventory` · `BookCopyAvailabilityTest::test_lost_and_retired_copies_are_never_available` | ✅ |
| **RN-06** | Solo el Director opera material patrimonial | `BusinessRulesTest::test_rn06_only_the_director_operates_a_restricted_copy` · `ReadingControllerTest::test_a_bibliotecario_cannot_register_a_restricted_copy` · `InspectionServiceTest::test_a_librarian_cannot_inspect_a_restricted_copy` | ✅ |
| **RN-07** | Trazabilidad y atribución en operaciones críticas | `BusinessRulesTest::test_rn07_restricted_readings_are_audited` · `InspectionServiceTest::test_inspection_is_audited` · `ActivityLogTest::test_user_update_writes_dirty_attributes_only` | ✅ |
| **RN-08** | Acceso autenticado y visibilidad del propio estado | `AuthenticationTest::test_users_can_authenticate_using_the_login_screen` · `::test_disabled_user_cannot_authenticate` · `ReaderStatusTest::test_a_reader_cannot_open_another_reader_status` · `::test_a_reader_only_sees_their_own_sanctions_and_readings` · `ReadingControllerTest::test_a_lector_cannot_access_the_reading_management` | ✅ |
| **RN-09** | El horario no bloquea la operatividad | `BusinessRulesTest::test_rn09_the_schedule_does_not_block_out_of_hours_operations` (lectura registrada a las 03:15) | ✅ |
| **RN-10** | Niveles de sanción y exclusividad del Director | `SanctionsBusinessRulesTest::test_rn_10_only_the_director_registers_incidents_and_sanctions` · `SanctionControllerTest::test_bibliotecario_and_lector_cannot_manage_sanctions` · `SanctionRuleControllerTest::test_bibliotecario_and_lector_cannot_manage_sanction_rules` | ✅ |
| **RN-11** | Incidencia física ≠ sanción automática | `SanctionsBusinessRulesTest::test_rn_11_an_incident_can_be_closed_without_any_sanction` · `IncidentControllerTest::test_closing_without_sanction_marks_the_incident_and_creates_nothing` | ✅ |
| **RN-12** | Jerarquía de actores y gobernanza de cuentas | `UserControllerTest::test_lector_cannot_access_users_management` · `::test_non_super_admin_cannot_create_users` · `RoleControllerTest::test_bibliotecario_cannot_edit_role_permissions` · `PermissionControllerTest::test_bibliotecario_cannot_view_permissions_index` | ✅ |
| **RN-13** | Acervo/donaciones y validación previa | `DonationControllerTest::test_bibliotecario_can_register_a_donation_as_received` · `::test_director_can_accept_a_donation` · `BookCopyControllerTest::test_copy_can_be_linked_to_an_accepted_bibliographic_donation` · `::test_copy_cannot_link_a_donation_that_is_not_accepted` · `::test_copy_cannot_link_a_non_bibliographic_donation` | ✅ |

## Resultados

| Motor | Tests | Pasan | Omitidos | Risky | Aserciones |
|---|---|---|---|---|---|
| SQLite `:memory:` | 509 | 478 | 31 (22 `@group pgsql` + 9 de vistas) | 0 | 1871 |
| PostgreSQL 17.12 (`ramo_sucre_test`) | _pendiente de la corrida final_ | — | — | — | — |

> Los 31 omitidos en SQLite son las pruebas que dependen de vistas, índices
> parciales o `CHECK` de PostgreSQL y que sí corren en la instancia del tailnet
> ([`09`](../09-postgres-de-verificacion.md)).

## Observaciones

- RN-01 se refuerza además con la migración F7-T2: las tablas de préstamo,
  reservas y multas ya no existen.
- RN-05 mantiene el catálogo de valores pendiente de definición institucional
  (RN.md §Decisiones), pero el flag por ejemplar y su exclusividad están
  cubiertos.
- RN-09 no depende de un horario configurado: el sistema no evalúa hora de
  atención en ninguna capa.
