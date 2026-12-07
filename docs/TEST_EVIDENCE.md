# Test evidence

Run `php artisan test` and paste the console output below before submission.

```
PASS  Tests\Unit\ExampleTest
  ✓ that true is true

   PASS  Tests\Feature\AuthTest
  ✓ login with valid credentials returns token
  ✓ login with invalid credentials is rejected
  ✓ api requires authentication
  ✓ register always creates a customer
  ✓ register validates input
  ✓ guest is redirected to login on web
  ✓ web login and logout

   PASS  Tests\Feature\CorridorAndRouteTest
  ✓ blocked corridor resolves detour and shared lanes without tenant leak
  ✓ api shipment creation supports transport mode and corridor
  ✓ corridor web and api rbac
  ✓ admin can update delay thresholds
  ✓ web locale can switch to indonesian and back

   PASS  Tests\Feature\DashboardTest
  ✓ metrics come from the database
  ✓ customer dashboard is scoped to own shipments
  ✓ empty database does not break the dashboard

   PASS  Tests\Feature\EtaDelayTest
  ✓ severity bands with default threshold
  ✓ threshold follows group configuration
  ✓ shipment is marked delayed when eta is after expected arrival
  ✓ shipment on time is not delayed
  ✓ delivered shipment compares actual arrival
  ✓ tracking event with new eta triggers delay
  ✓ changing expected arrival recalculates delay

   PASS  Tests\Feature\ExceptionTest
  ✓ operator opens exception and timeline marks it
  ✓ exception input is validated
  ✓ exception lifecycle sets resolved time
  ✓ exception cannot go back from investigating to open
  ✓ customer can read but not manage exceptions
  ✓ customer cannot read exceptions of other customers

   PASS  Tests\Feature\ExternalApiTest
  ✓ geocode returns places
  ✓ geocode handles empty results
  ✓ geocode handles server error
  ✓ geocode handles timeout
  ✓ geocode is not available to customers
  ✓ weather for current location
  ✓ weather failure is handled
  ✓ weather without known location returns empty data
  ✓ customer cannot read weather of foreign shipment

   PASS  Tests\Feature\SeederTest
  ✓ seeder creates consistent demo data
  ✓ seeder can run twice without duplicates

   PASS  Tests\Feature\ShipmentApiTest
  ✓ operator can create shipment
  ✓ client cannot set status when creating
  ✓ validation errors return 422
  ✓ origin and destination must differ
  ✓ customer cannot create shipment
  ✓ customer only sees own shipments
  ✓ staff sees all shipments with pagination
  ✓ search and filters
  ✓ update cannot change status
  ✓ operator cannot update terminal shipment
  ✓ only admin can delete
  ✓ show includes current location and eta
  ✓ carriers and locations are admin managed

   PASS  Tests\Feature\TrackingTest
  ✓ valid status progression
  ✓ invalid transition is rejected
  ✓ delivered shipment cannot go back
  ✓ event cannot be older than latest event
  ✓ event cannot be in the future
  ✓ history is preserved when new events are added
  ✓ tracking events cannot be modified or deleted
  ✓ timeline is chronological and marks exceptions
  ✓ current location uses latest valid event
  ✓ customer cannot add tracking events
  ✓ tracking requires a location or coordinates

   PASS  Tests\Feature\WebPagesTest
  ✓ login page renders
  ✓ each role can open the dashboard
  ✓ staff pages render
  ✓ web shipment creation flow
  ✓ customer cannot open staff pages
  ✓ customer sees only own shipment pages
  ✓ operator cannot open admin pages
  ✓ admin pages render and role can be changed
  ✓ notification can only be read by its owner

  Tests:    73 passed (310 assertions)
```

Coverage by area: authentication and registration, multi-modal transport and route corridor detours, parallel lane separation, shipment CRUD and validation, authorization per role (including customer isolation and 403/401 cases), status transitions, tracking history and chronology, ETA/delay rules and runtime threshold settings, exception lifecycle, dashboard metrics, external API success/empty/error/timeout, web pages per role, seeder consistency.
