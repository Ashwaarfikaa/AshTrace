# Test evidence

Output of `php artisan test --testdox` (SQLite in-memory, no network). CI runs the same on every push.

```text
PHPUnit 12.5.43 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.3.6
Configuration: ./phpunit.xml
   PASS  Tests\Unit\EtaServiceTest
  ✓ on schedule shipment has no delay                                    0.19s  
  ✓ overdue shipment is delayed by the time since expected arrival       0.01s  
  ✓ severity boundaries with data set "exactly 6h is l o w"              0.01s  
  ✓ severity boundaries with data set "6h01m rounds up to 7h => m e d i… 0.01s  
  ✓ severity boundaries with data set "exactly 24h is m e d i u m"       0.01s  
  ✓ severity boundaries with data set "24h01m => h i g h"                0.01s  
  ✓ severity boundaries with data set "1 minute late => 1h l o w"        0.01s  
  ✓ carrier reported eta drives the delay                                0.01s  
  ✓ late departure pushes the eta back                                   0.01s  
  ✓ delivered shipment uses actual arrival and group sla                 0.01s  
  ✓ cancelled shipment has no eta                                        0.01s  
  ✓ thresholds are configurable                                          0.02s  
  ✓ reason explains the values used                                      0.01s  
  ✓ refresh persists result and notifies when delay gets worse only      0.02s  
   PASS  Tests\Unit\ShipmentStatusTest
  ✓ happy path transitions are allowed
  ✓ skipping or reversing is rejected
  ✓ terminal statuses cannot go back
  ✓ cancel only before pickup
  ✓ exception workflow
   PASS  Tests\Feature\AdminTest
  ✓ admin area is restricted to administrators                           0.05s  
  ✓ customer cannot open master data and only admin can change it        0.02s  
  ✓ admin manages carriers and locations with audit trail                0.03s  
  ✓ used location cannot be deleted                                      0.01s  
  ✓ settings change thresholds and are audited                           0.02s  
  ✓ admin creates updates and deactivates users                          0.22s  
  ✓ deactivated user loses existing session and api access               0.02s  
  ✓ admin cannot demote or deactivate self                               0.01s  
  ✓ audit log lists shipment changes for admins                          0.02s  
  ✓ security headers are present                                         0.01s  
   PASS  Tests\Feature\ApiContractTest
  ✓ protected endpoints return 401 json without token                    0.02s  
  ✓ 404 does not leak model names                                        0.01s  
  ✓ login and token flow                                                 0.02s  
  ✓ register always creates a customer                                   0.01s  
  ✓ shipment crud authorization matrix                                   0.03s  
  ✓ operator cannot assign shipment to staff account                     0.01s  
  ✓ only draft or cancelled shipments can be deleted                     0.01s  
  ✓ partial update checks dates against stored values                    0.02s  
  ✓ delivered shipment is locked against edits                           0.01s  
  ✓ carriers and locations endpoints                                     0.02s  
  ✓ method not allowed is json                                           0.02s  
   PASS  Tests\Feature\AuthTest
  ✓ login page can be rendered                                           0.01s  
  ✓ users can authenticate using the login screen                        0.01s  
  ✓ users cannot authenticate with invalid password                      0.21s  
  ✓ authenticated user can logout                                        0.01s  
  ✓ guests cannot access dashboard                                       0.01s  
  ✓ customer can register via web                                        0.01s  
  ✓ api login returns sanctum bearer token                               0.01s  
  ✓ api login with invalid credentials returns 401                       0.01s  
  ✓ api user endpoint requires authentication                            0.01s  
  ✓ api user endpoint returns authenticated user profile                 0.01s  
   PASS  Tests\Feature\DashboardTest
  ✓ dashboard numbers come from the database                             0.03s  
  ✓ customer dashboard is scoped to own shipments                        0.02s  
  ✓ dashboard page renders for every role and requires login             0.03s  
   PASS  Tests\Feature\ExceptionTest
  ✓ operator opens exception which is logged on the timeline and audite… 0.02s  
  ✓ exception with new eta updates the delay                             0.02s  
  ✓ exception types and severity are validated                           0.02s  
  ✓ exception lifecycle open investigating resolved                      0.03s  
  ✓ cannot skip backwards in the workflow                                0.02s  
  ✓ customer can read own exceptions but not create or update            0.03s  
  ✓ exception cannot be opened on cancelled shipment                     0.01s  
  ✓ web form reports exception                                           0.03s  
   PASS  Tests\Feature\ExternalApiTest
  ✓ geocoding success                                                    0.04s  
  ✓ geocoding empty result                                               0.01s  
  ✓ geocoding server error and timeout do not throw                      0.63s  
  ✓ geocoding results are cached                                         0.01s  
  ✓ admin geocode endpoint status codes                                  0.32s  
  ✓ weather success and failure modes                                    0.32s  
  ✓ weather endpoint respects authorization and handles outage           0.33s  
   PASS  Tests\Feature\NotificationTest
  ✓ customer is notified about status changes and exceptions             0.04s  
  ✓ user reads only own notifications                                    0.05s  
  ✓ mark all read                                                        0.03s  
  ✓ mail channel is opt in                                               0.01s  
   PASS  Tests\Feature\SearchFilterTest
  ✓ search by shipment number                                            0.02s  
  ✓ filter by status carrier delay and route                             0.03s  
  ✓ filter by date range                                                 0.02s  
  ✓ sorting is whitelisted and works                                     0.02s  
  ✓ server side pagination and per page cap                              0.03s  
  ✓ web list filters and paginates                                       0.03s  
  ✓ customer search never leaks other customers rows                     0.02s  
   PASS  Tests\Feature\ShipmentTest
  ✓ operator can view shipments directory                                0.03s  
  ✓ customer only sees their own shipments in directory                  0.02s  
  ✓ operator can create shipment with items                              0.02s  
  ✓ customer cannot create shipment returns 403                          0.01s  
  ✓ customer can view own shipment                                       0.02s  
  ✓ customer cannot view another customers shipment returns 403          0.01s  
  ✓ validation fails if destination equals origin                        0.01s  
  ✓ validation fails if expected arrival before departure                0.01s  
  ✓ api customer cannot access other customers shipment returns 403      0.01s  
  ✓ api operator can create and view shipment                            0.02s  
   PASS  Tests\Feature\TrackingTest
  ✓ operator records valid transition via web                            0.02s  
  ✓ invalid status transition is rejected with 422 and nothing is saved  0.01s  
  ✓ delivered shipment cannot return to an earlier status                0.02s  
  ✓ event older than previous event is rejected                          0.02s  
  ✓ event in the future is rejected                                      0.01s  
  ✓ history is append only and timeline is chronological                 0.03s  
  ✓ free text location without coordinates is geocoded                   0.02s  
  ✓ geocoding failure does not block the event                           0.32s  
  ✓ customer cannot add tracking events                                  0.02s  
  ✓ customer sees own timeline but not internal remarks or other custom… 0.03s  
  ✓ delivery sets actual arrival and recalculates delay                  0.02s  
  ✓ cancel flow records event and blocks after pickup                    0.02s  
  ✓ map payload contains origin destination and tracking points          0.02s  
  Tests:    102 passed (426 assertions)
  Duration: 4.35s
Time: 00:04.270, Memory: 69.00 MB
Admin (Tests\Feature\Admin)
 ✔ Admin area is restricted to administrators
 ✔ Customer cannot open master data and only admin can change it
 ✔ Admin manages carriers and locations with audit trail
 ✔ Used location cannot be deleted
 ✔ Settings change thresholds and are audited
 ✔ Admin creates updates and deactivates users
 ✔ Deactivated user loses existing session and api access
 ✔ Admin cannot demote or deactivate self
 ✔ Audit log lists shipment changes for admins
 ✔ Security headers are present
Api Contract (Tests\Feature\ApiContract)
 ✔ Protected endpoints return 401 json without token
 ✔ 404 does not leak model names
 ✔ Login and token flow
 ✔ Register always creates a customer
 ✔ Shipment crud authorization matrix
 ✔ Operator cannot assign shipment to staff account
 ✔ Only draft or cancelled shipments can be deleted
 ✔ Partial update checks dates against stored values
 ✔ Delivered shipment is locked against edits
 ✔ Carriers and locations endpoints
 ✔ Method not allowed is json
Auth (Tests\Feature\Auth)
 ✔ Login page can be rendered
 ✔ Users can authenticate using the login screen
 ✔ Users cannot authenticate with invalid password
 ✔ Authenticated user can logout
 ✔ Guests cannot access dashboard
 ✔ Customer can register via web
 ✔ Api login returns sanctum bearer token
 ✔ Api login with invalid credentials returns 401
 ✔ Api user endpoint requires authentication
 ✔ Api user endpoint returns authenticated user profile
Dashboard (Tests\Feature\Dashboard)
 ✔ Dashboard numbers come from the database
 ✔ Customer dashboard is scoped to own shipments
 ✔ Dashboard page renders for every role and requires login
Eta Service (Tests\Unit\EtaService)
 ✔ On schedule shipment has no delay
 ✔ Overdue shipment is delayed by the time since expected arrival
 ✔ Severity boundaries with exactly·6h·is·LOW
 ✔ Severity boundaries with 6h01m·rounds·up·to·7h·=>·MEDIUM
 ✔ Severity boundaries with exactly·24h·is·MEDIUM
 ✔ Severity boundaries with 24h01m·=>·HIGH
 ✔ Severity boundaries with 1·minute·late·=>·1h·LOW
 ✔ Carrier reported eta drives the delay
 ✔ Late departure pushes the eta back
 ✔ Delivered shipment uses actual arrival and group sla
 ✔ Cancelled shipment has no eta
 ✔ Thresholds are configurable
 ✔ Reason explains the values used
 ✔ Refresh persists result and notifies when delay gets worse only
Exception (Tests\Feature\Exception)
 ✔ Operator opens exception which is logged on the timeline and audited
 ✔ Exception with new eta updates the delay
 ✔ Exception types and severity are validated
 ✔ Exception lifecycle open investigating resolved
 ✔ Cannot skip backwards in the workflow
 ✔ Customer can read own exceptions but not create or update
 ✔ Exception cannot be opened on cancelled shipment
 ✔ Web form reports exception
External Api (Tests\Feature\ExternalApi)
 ✔ Geocoding success
 ✔ Geocoding empty result
 ✔ Geocoding server error and timeout do not throw
 ✔ Geocoding results are cached
 ✔ Admin geocode endpoint status codes
 ✔ Weather success and failure modes
 ✔ Weather endpoint respects authorization and handles outage
Notification (Tests\Feature\Notification)
 ✔ Customer is notified about status changes and exceptions
 ✔ User reads only own notifications
 ✔ Mark all read
 ✔ Mail channel is opt in
Search Filter (Tests\Feature\SearchFilter)
 ✔ Search by shipment number
 ✔ Filter by status carrier delay and route
 ✔ Filter by date range
 ✔ Sorting is whitelisted and works
 ✔ Server side pagination and per page cap
 ✔ Web list filters and paginates
 ✔ Customer search never leaks other customers rows
Shipment (Tests\Feature\Shipment)
 ✔ Operator can view shipments directory
 ✔ Customer only sees their own shipments in directory
 ✔ Operator can create shipment with items
 ✔ Customer cannot create shipment returns 403
 ✔ Customer can view own shipment
 ✔ Customer cannot view another customers shipment returns 403
 ✔ Validation fails if destination equals origin
 ✔ Validation fails if expected arrival before departure
 ✔ Api customer cannot access other customers shipment returns 403
 ✔ Api operator can create and view shipment
Shipment Status (Tests\Unit\ShipmentStatus)
 ✔ Happy path transitions are allowed
 ✔ Skipping or reversing is rejected
 ✔ Terminal statuses cannot go back
 ✔ Cancel only before pickup
 ✔ Exception workflow
Tracking (Tests\Feature\Tracking)
 ✔ Operator records valid transition via web
 ✔ Invalid status transition is rejected with 422 and nothing is saved
 ✔ Delivered shipment cannot return to an earlier status
 ✔ Event older than previous event is rejected
 ✔ Event in the future is rejected
 ✔ History is append only and timeline is chronological
 ✔ Free text location without coordinates is geocoded
 ✔ Geocoding failure does not block the event
 ✔ Customer cannot add tracking events
 ✔ Customer sees own timeline but not internal remarks or other customers shipments
 ✔ Delivery sets actual arrival and recalculates delay
 ✔ Cancel flow records event and blocks after pickup
 ✔ Map payload contains origin destination and tracking points
OK (102 tests, 426 assertions)
```
