@php use App\Models\Equipment; @endphp
<div class="modal fade" id="equipmentModal" tabindex="-1" aria-hidden="true" data-modal-form>
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('equipment.store') }}">
                <x-modal-state id="equipmentModal" :action="route('equipment.store')" title="Add Equipment" />
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title">Add Equipment</h5>
                        <div class="modal-sub">Enter the equipment information. Property-office details are optional.</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="eq-name">Equipment Name</label>
                            <input id="eq-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="Example: Dell Desktop" required maxlength="100">
                            <x-field-error name="name" />
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label" for="eq-pno">Property Number</label>
                            <input id="eq-pno" name="property_no" class="form-control @error('property_no') is-invalid @enderror" value="{{ old('property_no') }}" placeholder="PC-032" required maxlength="50">
                            <x-field-error name="property_no" />
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label" for="eq-type">Type</label>
                            <select id="eq-type" name="type" class="form-select" data-default="Computer">
                                @foreach (Equipment::TYPES as $t)
                                    <option value="{{ $t }}" @selected(old('type', 'Computer') === $t)>{{ $t }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="type" />
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="eq-bm">Brand / Model</label>
                            <input id="eq-bm" name="brand_model" class="form-control" value="{{ old('brand_model') }}" placeholder="Dell OptiPlex 3080" maxlength="100">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="eq-sn">Serial Number</label>
                            <input id="eq-sn" name="serial_no" class="form-control" value="{{ old('serial_no') }}" placeholder="DL3080-032" maxlength="100">
                        </div>
                        <div class="col-md-4 col-6">
                            <label class="form-label" for="eq-date">Date Acquired</label>
                            <input id="eq-date" type="date" name="date_acquired" class="form-control @error('date_acquired') is-invalid @enderror" value="{{ old('date_acquired') }}" max="{{ today()->toDateString() }}">
                            <x-field-error name="date_acquired" />
                        </div>
                        <div class="col-md-4 col-6">
                            <label class="form-label" for="eq-status">Status</label>
                            <select id="eq-status" name="status" class="form-select" data-default="Working">
                                @foreach (array_diff(Equipment::STATUSES, ['Archived']) as $s)
                                    <option value="{{ $s }}" @selected(old('status', 'Working') === $s)>{{ $s }}</option>
                                @endforeach
                                <option value="Archived">Archived (archive with the Archive button)</option>
                            </select>
                            <x-field-error name="status" />
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="eq-loc">Location</label>
                            <input id="eq-loc" name="location" class="form-control" value="{{ old('location') }}" placeholder="Station 32" maxlength="100">
                        </div>
                        <div class="col-md-6" @if ($labs->count() < 2) hidden @endif>
                            <label class="form-label" for="eq-lab">Laboratory</label>
                            <select id="eq-lab" name="lab_id" class="form-select" data-default="{{ $labs->first()?->id }}">
                                @foreach ($labs as $l)
                                    <option value="{{ $l->id }}" @selected((string) old('lab_id') === (string) $l->id)>{{ $l->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="eq-parent">Part of workstation <span class="text-muted fw-normal">(monitor, keyboard, mouse…)</span></label>
                            <select id="eq-parent" name="parent_id" class="form-select @error('parent_id') is-invalid @enderror" data-default="">
                                <option value="">— not grouped —</option>
                                @foreach ($workstations as $w)
                                    <option value="{{ $w->id }}" @selected((string) old('parent_id') === (string) $w->id)>{{ $w->property_no }} · {{ $w->name }}</option>
                                @endforeach
                            </select>
                            <x-field-error name="parent_id" />
                        </div>
                    </div>

                    <details class="mt-3" @if ($errors->hasAny(['acquisition_cost', 'warranty_until'])) open @endif>
                        <summary class="small fw-semibold text-primary">Property office details</summary>
                        <div class="row g-3 mt-1">
                            <div class="col-md-6">
                                <label class="form-label" for="eq-acc">Accountable person</label>
                                <input id="eq-acc" name="accountable_person" class="form-control" value="{{ old('accountable_person') }}" placeholder="Person who signed the property receipt" maxlength="100">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="eq-sup">Supplier</label>
                                <input id="eq-sup" name="supplier" class="form-control" value="{{ old('supplier') }}" maxlength="100">
                            </div>
                            <div class="col-md-6 col-6">
                                <label class="form-label" for="eq-cost">Acquisition cost (₱)</label>
                                <input id="eq-cost" type="number" step="0.01" min="0" name="acquisition_cost" class="form-control @error('acquisition_cost') is-invalid @enderror" value="{{ old('acquisition_cost') }}">
                                <x-field-error name="acquisition_cost" />
                            </div>
                            <div class="col-md-6 col-6">
                                <label class="form-label" for="eq-war">Warranty until</label>
                                <input id="eq-war" type="date" name="warranty_until" class="form-control @error('warranty_until') is-invalid @enderror" value="{{ old('warranty_until') }}">
                                <x-field-error name="warranty_until" />
                            </div>
                        </div>
                    </details>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Add Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>
