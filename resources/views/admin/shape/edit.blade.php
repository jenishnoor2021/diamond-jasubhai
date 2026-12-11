@extends('layouts.admin')
@section('content')
<div class="row mt-3">
  <div class="col-lg-8 mx-auto">
    <div class="card">
      <div class="card-body">
        @if (session('error'))
        <div class="alert text-white pl-3 pt-2 pb-2" style="background-color:red">
          {{ session('error') }}
        </div>
        @endif
        <div class="card-title">Edit Shape</div>
        <hr>
        <form method="POST" action="{{ route('admin.shape.update', $shape->id) }}" class="form-horizontal" name="editshapeform">
          @csrf
          @method('PATCH')
          <div class="row">
            <div class="col-6">
              <div class="form-group">
                <label for="name">Shape Name</label>
                <input type="text" name="name" class="form-control form-control-rounded" id="name" placeholder="Enter Shape Name" value="{{ old('name', $shape->name) }}" {{ $shape->name === 'Round' ? 'readonly' : 'required' }}>
                @if($errors->has('name'))
                <div class="error text-danger">{{ $errors->first('name') }}</div>
                @endif
              </div>
            </div>
            <div class="col-6">
              <div class="form-group">
                <label for="label">Display Label (Optional)</label>
                <input type="text" name="label" class="form-control form-control-rounded" id="label" placeholder="Leave blank to use Shape Name" value="{{ old('label', $shape->label) }}">
                @if($errors->has('label'))
                <div class="error text-danger">{{ $errors->first('label') }}</div>
                @endif
              </div>
            </div>
          </div>
          <div class="form-group">
            <button type="submit" class="btn btn-light btn-round px-5">Update</button>
            <a href="{{ route('admin.shape.index') }}" class="btn btn-secondary btn-round px-4">Back</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div><!--End Row-->
@endsection

@section('script')
<script>
  $(function() {
    $("form[name='editshapeform']").validate({
      rules: {
        name: {
          required: true,
        }
      },
      submitHandler: function(form) {
        form.submit();
      }
    });
  });
</script>
@endsection
