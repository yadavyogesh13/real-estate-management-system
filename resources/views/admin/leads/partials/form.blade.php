
<form id="leadForm">

    <input type="hidden" id="leadId" name="lead_id">

    {{-- Customer Information --}}
    <div class="mb-4">
        <h6 class="border-bottom pb-2 mb-3">
            <i class="bi bi-person me-1"></i>
            Customer Information
        </h6>

        <div class="row g-3">

            <div class="col-md-6">
                <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                <input type="text"
                       name="name"
                       id="leadName"
                       class="form-control"
                       maxlength="150"
                       required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                <input type="text"
                       name="phone"
                       id="leadPhone"
                       class="form-control"
                       maxlength="20"
                       required>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Email Address</label>
                <input type="email"
                       name="email"
                       id="leadEmail"
                       class="form-control"
                       maxlength="150">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Alternate Phone</label>
                <input type="text"
                       name="alternate_phone"
                       id="leadAlternatePhone"
                       class="form-control"
                       maxlength="20">
                <div class="invalid-feedback"></div>
            </div>

        </div>
    </div>


    {{-- Enquiry Information --}}
    <div class="mb-4">

        <h6 class="border-bottom pb-2 mb-3">
            <i class="bi bi-chat-left-text me-1"></i>
            Enquiry Information
        </h6>

        <div class="row g-3">

            <div class="col-md-4">
                <label class="form-label">Lead Source <span class="text-danger">*</span></label>
                <select name="source" id="leadSource" class="form-select" required>
                    <option value="">Select Source</option>
                    <option value="website">Website</option>
                    <option value="whatsapp">WhatsApp</option>
                    <option value="facebook">Facebook</option>
                    <option value="instagram">Instagram</option>
                    <option value="google">Google</option>
                    <option value="referral">Referral</option>
                    <option value="walk_in">Walk In</option>
                    <option value="phone">Phone</option>
                    <option value="other">Other</option>
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Priority</label>
                <select name="priority" id="leadPriority" class="form-select">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                    <option value="urgent">Urgent</option>
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Preferred Listing Type</label>
                <select name="preferred_listing_type"
                        id="leadPreferredListingType"
                        class="form-select">
                    <option value="">Select Type</option>
                    <option value="sale">Sale</option>
                    <option value="rent">Rent</option>
                    <option value="lease">Lease</option>
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-12">
                <label class="form-label">Enquiry Message</label>
                <textarea name="message"
                          id="leadMessage"
                          class="form-control"
                          rows="3"
                          placeholder="Customer requirements and enquiry details..."></textarea>
                <div class="invalid-feedback"></div>
            </div>

        </div>
    </div>


    {{-- Budget Information --}}
    <div class="mb-4">

        <h6 class="border-bottom pb-2 mb-3">
            <i class="bi bi-currency-rupee me-1"></i>
            Budget Information
        </h6>

        <div class="row g-3">

            <div class="col-md-6">
                <label class="form-label">Minimum Budget (₹)</label>
                <input type="number"
                       name="budget_min"
                       id="leadBudgetMin"
                       class="form-control"
                       min="0"
                       step="0.01">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Maximum Budget (₹)</label>
                <input type="number"
                       name="budget_max"
                       id="leadBudgetMax"
                       class="form-control"
                       min="0"
                       step="0.01">
                <div class="invalid-feedback"></div>
            </div>

        </div>
    </div>


    {{-- Property Preferences --}}
    <div class="mb-4">

        <h6 class="border-bottom pb-2 mb-3">
            <i class="bi bi-house me-1"></i>
            Property Preferences
        </h6>

        <div class="row g-3">

            <div class="col-md-6">
                <label class="form-label">Preferred Category</label>
                <select name="preferred_category_id"
                        id="leadCategory"
                        class="form-select">
                    <option value="">Select Category</option>
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-6">
                <label class="form-label">Preferred Location</label>
                <select name="preferred_location_id"
                        id="leadLocation"
                        class="form-select">
                    <option value="">Select Location</option>
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Preferred Bedrooms</label>
                <select name="preferred_bedrooms"
                        id="leadBedrooms"
                        class="form-select">
                    <option value="">Select Bedrooms</option>
                    <option value="1">1 BHK</option>
                    <option value="2">2 BHK</option>
                    <option value="3">3 BHK</option>
                    <option value="4">4 BHK</option>
                    <option value="5">5 BHK</option>
                    <option value="6">6+ BHK</option>
                </select>
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Minimum Area</label>
                <input type="number"
                       name="preferred_area_min"
                       id="leadAreaMin"
                       class="form-control"
                       min="0"
                       step="0.01">
                <div class="invalid-feedback"></div>
            </div>

            <div class="col-md-4">
                <label class="form-label">Maximum Area</label>
                <input type="number"
                       name="preferred_area_max"
                       id="leadAreaMax"
                       class="form-control"
                       min="0"
                       step="0.01">
                <div class="invalid-feedback"></div>
            </div>

        </div>
    </div>

</form>
