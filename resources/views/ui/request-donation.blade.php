<x-layouts.sidebar heading="Request Donation" subheading="Fill out the form below to request blood donation">

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card p-4">
                <p class="fw-semibold mb-1">Post a Donation Request</p>
                <p class="text-secondary small mb-4">Provide accurate information so the blood bank can review your request</p>

                <form>
                    <div class="mb-3">
                        <label class="form-label">Blood Bank / Facility</label>
                        <select class="form-select"><option>Select a verified blood bank...</option></select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Blood Type Needed</label>
                            <select class="form-select"><option>Select type</option></select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Units Needed</label>
                            <input type="number" class="form-control" value="1" min="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Needed By</label>
                            <input type="date" class="form-control">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Hospital / Location</label>
                        <input type="text" class="form-control" placeholder="e.g. City General Hospital">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Reason / Purpose</label>
                        <textarea class="form-control" rows="3" placeholder="e.g. surgery, accident, treatment"></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">Doctor's Requirement / Proof Document</label>
                        <input type="file" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                        <div class="form-text">The blood bank will review this to confirm priority level.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary">Cancel</button>
                        <button type="button" class="btn btn-primary"><i class="bi bi-send"></i> Post Request</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-3 mb-3">
                <p class="section-title"><i class="bi bi-info-circle text-primary"></i> What Happens Next?</p>
                <div class="d-flex gap-2 mb-3">
                    <span class="badge-status badge-urgent" style="border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;">1</span>
                    <div><strong class="d-block small">Sent to blood bank</strong><span class="text-secondary small">They check stock and review your document</span></div>
                </div>
                <div class="d-flex gap-2 mb-3">
                    <span class="badge-status badge-urgent" style="border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;">2</span>
                    <div><strong class="d-block small">Stock confirmed</strong><span class="text-secondary small">Fulfilled directly, or referred to nearest facility with stock</span></div>
                </div>
                <div class="d-flex gap-2">
                    <span class="badge-status badge-urgent" style="border-radius:50%;width:26px;height:26px;display:flex;align-items:center;justify-content:center;">3</span>
                    <div><strong class="d-block small">Coordinate pickup</strong><span class="text-secondary small">Work with the facility to complete it</span></div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.sidebar>