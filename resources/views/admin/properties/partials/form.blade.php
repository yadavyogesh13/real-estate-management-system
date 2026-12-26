<input type="hidden" id="propertyId">

<div id="formError" class="alert alert-danger d-none" role="alert"></div>

<div class="row g-3">

    <div class="col-md-8">
        <label class="form-label">Property Title *</label>
        <input type="text" name="title" class="form-control" required>
    </div>

    <div class="col-md-4">
        <label class="form-label">Listing Type *</label>
        <select name="listing_type" class="form-select" required>
            <option value="sale">Sale</option>
            <option value="rent">Rent</option>
            <option value="lease">Lease</option>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Category *</label>
        <select name="category_id" id="category_id" class="form-select" required>
            <option value="">Select category</option>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Location *</label>
        <select name="location_id" id="location_id" class="form-select" required>
            <option value="">Select location</option>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Transaction Type *</label>
        <select name="transaction_type" class="form-select" required>
            <option value="new">New</option>
            <option value="resale">Resale</option>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Property Condition</label>
        <select name="property_condition" class="form-select">
            <option value="">Select condition</option>
            <option value="ready_to_move">Ready to Move</option>
            <option value="under_construction">Under Construction</option>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Price *</label>
        <input type="number" name="price" min="0" step="0.01"
               class="form-control" required>
    </div>

    <div class="col-md-4">
        <label class="form-label">Maintenance Charge</label>
        <input type="number" name="maintenance_charge" min="0"
               step="0.01" class="form-control">
    </div>

    <div class="col-md-4">
        <label class="form-label">Security Deposit</label>
        <input type="number" name="security_deposit" min="0"
               step="0.01" class="form-control">
    </div>

    <div class="col-md-4">
        <div class="form-check mt-4">
            <input type="checkbox" name="price_negotiable" value="1"
                   class="form-check-input" id="price_negotiable">
            <label class="form-check-label" for="price_negotiable">
                Price Negotiable
            </label>
        </div>
    </div>

    <div class="col-md-3">
        <label class="form-label">Area</label>
        <input type="number" name="area" min="0" step="0.01"
               class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Area Unit</label>
        <select name="area_unit" class="form-select">
            <option value="sqft">Sq. Ft.</option>
            <option value="sqyd">Sq. Yard</option>
            <option value="sqm">Sq. Meter</option>
            <option value="acre">Acre</option>
            <option value="hectare">Hectare</option>
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label">Bedrooms</label>
        <input type="number" name="bedrooms" min="0" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Bathrooms</label>
        <input type="number" name="bathrooms" min="0" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Balconies</label>
        <input type="number" name="balconies" min="0" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Floor Number</label>
        <input type="number" name="floor_number" min="0" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Total Floors</label>
        <input type="number" name="total_floors" min="0" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Furnishing</label>
        <select name="furnishing_status" class="form-select">
            <option value="">Select</option>
            <option value="unfurnished">Unfurnished</option>
            <option value="semi_furnished">Semi Furnished</option>
            <option value="furnished">Furnished</option>
        </select>
    </div>

    <div class="col-md-3">
        <label class="form-label">Parking Space</label>
        <input type="number" name="parking_spaces" min="0" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Facing</label>
        <input type="text" name="facing" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Possession Date</label>
        <input type="date" name="possession_date" class="form-control">
    </div>

    <div class="col-md-6">
        <label class="form-label">Address</label>
        <textarea name="address" class="form-control" rows="2"></textarea>
    </div>

    <div class="col-md-3">
        <label class="form-label">Latitude</label>
        <input type="number" name="latitude" step="any" class="form-control">
    </div>

    <div class="col-md-3">
        <label class="form-label">Longitude</label>
        <input type="number" name="longitude" step="any" class="form-control">
    </div>

    <div class="col-12">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="4"></textarea>
    </div>

    <div class="col-12">
        <label class="form-label">Amenities</label>
        <div id="amenitiesList" class="row g-2">
            <div class="text-muted">Loading amenities...</div>
        </div>
    </div>

    <div class="col-12">
        <label class="form-label">Property Images</label>
        <input type="file"
               name="images[]"
               id="propertyImages"
               class="form-control"
               accept=".jpg,.jpeg,.png,.webp"
               multiple>

        <small class="text-muted">
            Maximum 15 images, 5 MB per image. JPG, PNG and WebP.
        </small>

        <div id="imagePreview" class="row g-2 mt-2"></div>
        <div id="existingImagesSection" class="d-none mt-3">
            <label class="form-label">Existing Images</label>
            <div id="existingImages" class="row g-2"></div>
        </div>
    </div>

    <div class="col-12">
        <div class="form-check">
            <input type="checkbox"
                   name="is_featured"
                   value="1"
                   id="is_featured"
                   class="form-check-input">
            <label class="form-check-label" for="is_featured">
                Mark as Featured Property
            </label>
        </div>
    </div>

</div>