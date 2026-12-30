<section class="panel form-panel">
    <div class="section-heading"><div><h2>Request a vehicle</h2><p>Give the transport officer enough information to review your journey.</p></div></div>
    <form method="post" action="index.php?page=new-request" class="form-grid">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
        <label>Travel start <input type="datetime-local" name="travel_start" required></label>
        <label>Expected return <input type="datetime-local" name="expected_return" required></label>
        <label>Pickup location <input type="text" name="pickup_location" maxlength="180" required></label>
        <label>Destination <input type="text" name="destination" maxlength="180" required></label>
        <label>Number of passengers <input type="number" name="passenger_count" min="1" max="100" required></label>
        <label class="full-width">Passenger information <input type="text" name="passenger_information" maxlength="500" placeholder="Names or other relevant details, if required"></label>
        <label class="full-width">Purpose of travel <textarea name="purpose" rows="4" maxlength="2000" required></textarea></label>
        <div class="form-actions full-width"><button class="button" type="submit">Submit request</button><a class="button button-secondary" href="index.php?page=requests">Cancel</a></div>
    </form>
</section>
