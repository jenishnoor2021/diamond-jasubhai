@extends('layouts.admin')
@section('content')
<div class="row mt-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-body">
        @if(session()->has('message'))
        <div class="alert text-white" style="background-color:green">
          {{ session()->get('message') }}
        </div>
        @endif
        <div class="card-title">
          <h4>ADD Shape</h4>
        </div>
        <hr>
        <form method="POST" action="{{ route('admin.shape.store') }}" class="form-horizontal" name="shapeform">
          @csrf
          <div class="form-group">
            <label for="name">Shape Name</label>
            <input type="text" name="name" class="form-control form-control-rounded" id="name" placeholder="Enter Shape Name (e.g. Oval)" value="{{ old('name') }}" required>
            @if($errors->has('name'))
            <div class="error text-danger">{{ $errors->first('name') }}</div>
            @endif
          </div>
          <div class="form-group">
            <label for="label">Display Label (Optional)</label>
            <input type="text" name="label" class="form-control form-control-rounded" id="label" placeholder="Leave blank to use Shape Name" value="{{ old('label') }}">
            @if($errors->has('label'))
            <div class="error text-danger">{{ $errors->first('label') }}</div>
            @endif
          </div>
          <div class="form-group">
            <button type="submit" class="btn btn-light btn-round px-5"><i class="fa fa-plus"></i> ADD</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      @if (session('success'))
      <div class="alert text-white pl-3 pt-2 pb-2" style="background-color:green">
        {{ session('success') }}
      </div>
      @endif
      @if (session('error'))
      <div class="alert text-white pl-3 pt-2 pb-2" style="background-color:red">
        {{ session('error') }}
      </div>
      @endif
      <div class="card-header d-flex justify-content-between align-items-center">
        <h4>Shape List</h4>
      </div>
      <div class="table-responsive">
        <table class="table align-items-center table-flush table-borderless">
          <thead>
            <tr>
              <th>Action</th>
              <th>Shape Name</th>
              <th>Display Label</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach($shapes as $shape)
            <tr>
              <td>
                @if($shape->name != 'Round')
                <a href="{{ route('admin.shape.edit', $shape->id) }}"><i class="fa fa-edit" style="color:white;font-size:15px;background-color:#0275d8;padding:8px;border-radius:500px;"></i></a>
                <a href="{{ route('admin.shape.destroy', $shape->id) }}" onclick="return confirm('Sure ! You want to delete ?');"><i class="fa fa-trash" style="color:white;font-size:15px;background-color:red;padding:8px;border-radius:500px;"></i></a>
                @else
                <span class="badge badge-info">Protected</span>
                @endif
              </td>
              <td>{{ $shape->name }}</td>
              <td>{{ $shape->display_label }}</td>
              <td>
                @if($shape->name == 'Round')
                <span class="btn btn-success btn-sm disabled">Active</span>
                @elseif($shape->is_active == 1)
                <a href="{{ route('admin.shape.active', $shape->id) }}" class="btn btn-success btn-sm">Active</a>
                @else
                <a href="{{ route('admin.shape.active', $shape->id) }}" class="btn btn-danger btn-sm">De-active</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div><!--End Row-->
@endsection

@section('script')
<script>
  $(function() {
    $("form[name='shapeform']").validate({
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
