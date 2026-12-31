@php
    $checkedPermissions = collect($checkedPermissions ?? old('permissions', []));
@endphp

<div class="form-group">

    <label>Permissions</label>

    @if($permissionGroups->isEmpty())

        <p class="text-muted">
            No permissions exist yet. Run the RolesAndPermissionsSeeder.
        </p>

    @endif

    <div class="row">

        @foreach($permissionGroups as $group => $permissions)

            <div class="col-md-4 mb-3">

                <div class="card card-outline card-secondary h-100">

                    <div class="card-header py-2">

                        <h6 class="card-title mb-0 text-capitalize">
                            {{ str_replace('-', ' ', $group) }}
                        </h6>

                    </div>

                    <div class="card-body py-2">

                        @foreach($permissions as $permission)

                            <div class="form-check">

                                <input class="form-check-input"
                                       type="checkbox"
                                       name="permissions[]"
                                       id="permission-{{ $permission->id }}"
                                       value="{{ $permission->name }}"
                                       @checked($checkedPermissions->contains($permission->name))>

                                <label class="form-check-label" for="permission-{{ $permission->id }}">
                                    {{ \Illuminate\Support\Str::afterLast($permission->name, '.') }}
                                </label>

                            </div>

                        @endforeach

                    </div>

                </div>

            </div>

        @endforeach

    </div>

    @error('permissions')
        <small class="text-danger d-block mt-1">{{ $message }}</small>
    @enderror

</div>
