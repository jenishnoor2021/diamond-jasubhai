<?php

use App\Models\Dimond;
use App\Models\Process;
?>
@extends('layouts.admin')
@section('content')
@section('style')
<!-- DataTables CSS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.12.1/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.3/css/buttons.dataTables.min.css">
<style>
  .dt-button.buttons-html5 {
    background-color: aliceblue;
  }
</style>
@endsection
<div class="row mt-3">
  <div class="col-lg-12 mx-auto">
    <div class="card">
      <div class="card-body">

        <div class="card-title">
          <h4>Worker Report</h4>
        </div>
        <hr>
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
        <form action="{{ route('generate-worker-pdf') }}" id="myWorkerForm" method="get">
          @csrf
          <div class="row">
            <div class="col-2">
              <div class="form-group">
                <label for="category">Category</label>
                <select name="category" id="category" class="custom-select form-control form-control-rounded" required>
                  <option value="">Select category</option>
                  <option value="all" {{ request()->category == 'all' ? 'selected' : '' }}>ALL</option>
                  <option value="Inner" {{ request()->category == 'Inner' ? 'selected' : '' }}>Inner Worker</option>
                  <option value="Outter" {{ request()->category == 'Outter' ? 'selected' : '' }}>Outter Worker</option>
                </select>
                @if($errors->has('designation'))
                <div class="error text-danger">{{ $errors->first('designation') }}</div>
                @endif
              </div>
            </div>
            <div class="col-3">
              <div class="form-group">
                <label for="designation">Designation</label>
                <select name="designation" id="designation" class="custom-select form-control form-control-rounded" required>
                  <option value="">Select designation</option>
                  <option value="all" {{ request()->designation == 'all' ? 'selected' : '' }}>ALL</option>
                  @foreach($designations as $designation)
                  <option value="{{$designation->name}}" {{ request()->designation == $designation->name ? 'selected' : '' }}>{{$designation->name}}</option>
                  @endforeach
                </select>
                @if($errors->has('designation'))
                <div class="error text-danger">{{ $errors->first('designation') }}</div>
                @endif
              </div>
            </div>
            <div class="col-3">
              <div class="form-group">
                <label for="worker_name">Worker</label>
                <select name="worker_name" id="worker_name" class="custom-select form-control form-control-rounded" required>
                  <option value="">Select worker</option>
                  @if(request()->has('worker_name'))
                  <option value="{{ request()->get('worker_name') }}" selected>{{ request()->get('worker_name') }}</option>
                  @endif
                </select>
                @if($errors->has('worker_name'))
                <div class="error text-danger">{{ $errors->first('worker_name') }}</div>
                @endif
              </div>
            </div>
            <div class="col-3">
              <div class="form-group">
                <label for="which_diamond">Date</label>
                <select name="which_diamond" id="which_diamond" class="custom-select form-control form-control-rounded" required>
                  <option value="delevery_date" {{ request()->get('which_diamond') == 'delevery_date' ? 'selected' : '' }}>Deliverd</option>
                  <option value="updated_at" {{ request()->get('which_diamond') == 'updated_at' ? 'selected' : '' }}>Reguler</option>
                </select>
                @if($errors->has('which_diamond'))
                <div class="error text-danger">{{ $errors->first('which_diamond') }}</div>
                @endif
              </div>
            </div>
            <div class="col-2">
              <div class="form-group">
                <label for="start_date">Start Date:</label>
                <input type="date" name="start_date" class="form-control form-control-rounded" id="start_date" value="{{ request()->get('start_date', old('start_date')) }}" required>
                @if($errors->has('start_date'))
                <div class="error text-danger">{{ $errors->first('start_date') }}</div>
                @endif
              </div>
            </div>
            <div class="col-2">
              <div class="form-group">
                <label for="end_date">End Date:</label>
                <input type="date" name="end_date" class="form-control form-control-rounded" id="end_date" value="{{ request()->get('end_date', old('end_date')) }}" required>
                @if($errors->has('end_date'))
                <div class="error text-danger">{{ $errors->first('end_date') }}</div>
                @endif
              </div>
            </div>
          </div>
          <div class="form-group">
            <!-- <button type="submit" class="btn btn-light btn-round px-5">Generate PDF</button> -->
            <button type="button" id="get_list" class="btn btn-light btn-round px-5 mt-4">List</button>
            <button type="button" id="download_list" class="btn btn-light btn-round px-5 mt-4">Download</button>
            <button type="button" id="export_excel" class="btn btn-light btn-round px-5 mt-4">Export Excel</button>
            <a href="/admin/worker_report" class="btn btn-light btn-round px-5 mt-4">Clear</a>
          </div>
        </form>
      </div>
      <div>
        @if(count($data) > 0)
        @foreach ($worker_detail as $worker)
        <center>
          <h4 style="margin-top:20px">{{$worker->fname}}&nbsp;{{$worker->lname}}</h4>
        </center>
        <div class="table-responsive">
          <table id="exportworkerTable_{{ $worker->id }}" class="table align-items-center table-flush table-borderless">
            <thead>
              <tr>
                <th>Sr.</th>
                <th>Dimond Name</th>
                <th>Dimond barcode</th>
                <th>Party Name</th>
                <th>Issues Date</th>
                <th>Return Date</th>
                <th>Issues Weight</th>
                <th>Return Weight</th>
                <th>Required Weight</th>
                <th width="20%">Amount</th>
                <th>Shape</th>
                <th>clarity</th>
                <th>color</th>
                <th>cut</th>
                <th>polish</th>
                <th>symmetry</th>
                <th>Created date</th>
                <th>Delivery date</th>
              </tr>
            </thead>
            @php
            $p = 1;
            @endphp
            <tbody>
              <?php
              $dimondsBarcodeArray = [];
              ?>
              @php
              $workerData = $data->where('worker_name', $worker->fname);

              // Get first issue_weight
              // $firstIssueWeight = optional($workerData->first())->issue_weight;

              // Get last return_weight
              $lastReturnWeight = optional($workerData->last())->return_weight;
              $workerTotalIssueWeight = 0;
              $workerTotalReturnWeight = 0;
              $workerTotalRequiredWeight = 0;
              @endphp

              @foreach($data as $key=>$da)
              @if($worker->fname == $da->worker_name)
              <?php
              $category = $_GET['category'];
              $getdimond = Dimond::where('barcode_number', $da->dimonds_barcode)->first();
              $which_diamond = $_GET['which_diamond'];
              // if ($which_diamond == 'updated_at') {
              $rw = $da->return_weight;
              // } else {
              //   $returndimond = Process::where('dimonds_barcode', $da->dimonds_barcode)->where('designation', 'Grading')->latest()->first();
              //   $rw = isset($returndimond->return_weight) ? $returndimond->return_weight : '';
              // }

              $lastrecord = Process::where('dimonds_barcode', $da->dimonds_barcode)->where('worker_name', $worker->fname)->latest()->first();
              $lastReturnWeight = $lastrecord->return_weight;

              if (isset($getdimond) && ($da->price != 0) && ($category == "Inner")) { ?>
                <tr>
                  <td>{{$p}}</td>
                  <td>{{ $da->dimonds->dimond_name }}</td>
                  <td>{{ $da->dimonds_barcode }}</td>
                  <td>{{ optional($getdimond->parties)->fname ?? '-' }}</td>
                  <td>{{ \Carbon\Carbon::parse($da->issue_date)->format('d-m-Y') }}</td>
                  <td>{{ \Carbon\Carbon::parse($da->return_date)->format('d-m-Y') }}</td>
                  <td>{{ $da->issue_weight }}</td>
                  <td>{{ isset($lastReturnWeight) ? $lastReturnWeight : '' }}</td>
                  <td>{{ $getdimond->required_weight }}</td>
                  <td>{{ $da->price }}</td>
                  <td>{{ $getdimond->shape }}</td>
                  <td>{{$getdimond->clarity}}</td>
                  <td>{{$getdimond->color}}</td>
                  <td>{{$getdimond->cut}}</td>
                  <td>{{$getdimond->polish}}</td>
                  <td>{{$getdimond->symmetry}}</td>
                  <td>{{ \Carbon\Carbon::parse($getdimond->created_at)->format('d-m-Y')}}</td>
                  <td>{{ \Carbon\Carbon::parse($getdimond->delevery_date)->format('d-m-Y') }}</td>
                  @php
                  $p += 1;
                  $workerTotalIssueWeight += floatval($da->issue_weight ?: 0);
                  $workerTotalReturnWeight += floatval($lastReturnWeight ?: 0);
                  $workerTotalRequiredWeight += floatval($getdimond->required_weight ?: 0);
                  @endphp
                </tr>
              <?php } elseif ($category == "Outter" && !in_array($da->dimonds_barcode, $dimondsBarcodeArray)) {
                $dimondsBarcodeArray[] = $da->dimonds_barcode;
              ?>
                <tr>
                  <td>{{$p}}</td>
                  <td>{{ $da->dimonds->dimond_name }}</td>
                  <td>{{ $da->dimonds_barcode }}</td>
                  <td>{{ optional($getdimond->parties)->fname ?? '-' }}</td>
                  <td>{{ \Carbon\Carbon::parse($da->issue_date)->format('d-m-Y') }}</td>
                  <td>{{ \Carbon\Carbon::parse($da->return_date)->format('d-m-Y') }}</td>
                  <td>{{ $da->issue_weight }}</td>
                  <td>{{ isset($lastReturnWeight) ? $lastReturnWeight : '' }}</td>
                  <td>{{ $getdimond->required_weight }}</td>
                  <td>{{ $da->price }}</td>
                  <td>{{ $getdimond->shape }}</td>
                  <td>{{$getdimond->clarity}}</td>
                  <td>{{$getdimond->color}}</td>
                  <td>{{$getdimond->cut}}</td>
                  <td>{{$getdimond->polish}}</td>
                  <td>{{$getdimond->symmetry}}</td>
                  <td>{{ \Carbon\Carbon::parse($getdimond->created_at)->format('d-m-Y')}}</td>
                  <td>{{ \Carbon\Carbon::parse($getdimond->delevery_date)->format('d-m-Y') }}</td>
                  @php
                  $p += 1;
                  $workerTotalIssueWeight += floatval($da->issue_weight ?: 0);
                  $workerTotalReturnWeight += floatval($lastReturnWeight ?: 0);
                  $workerTotalRequiredWeight += floatval($getdimond->required_weight ?: 0);
                  @endphp
                </tr>
                <?php } else {
                if ($da->price != 0) { ?>
                  <tr>
                    <td>{{$p}}</td>
                    <td>{{ $da->dimonds->dimond_name }}</td>
                    <td>{{ $da->dimonds_barcode }}</td>
                    <td>{{ optional($getdimond->parties)->fname ?? '-' }}</td>
                    <td>{{ \Carbon\Carbon::parse($da->issue_date)->format('d-m-Y') }}</td>
                    <td>{{ \Carbon\Carbon::parse($da->return_date)->format('d-m-Y') }}</td>
                    <td>{{ $da->issue_weight }}</td>
                    <td>{{ isset($lastReturnWeight) ? $lastReturnWeight : '' }}</td>
                    <td>{{ $getdimond->required_weight }}</td>
                    <td>{{ $da->price }}</td>
                    <td>{{ $getdimond->shape }}</td>
                    <td>{{$getdimond->clarity}}</td>
                    <td>{{$getdimond->color}}</td>
                    <td>{{$getdimond->cut}}</td>
                    <td>{{$getdimond->polish}}</td>
                    <td>{{$getdimond->symmetry}}</td>
                    <td>{{ \Carbon\Carbon::parse($getdimond->created_at)->format('d-m-Y')}}</td>
                    <td>{{ \Carbon\Carbon::parse($getdimond->delevery_date)->format('d-m-Y') }}</td>
                    @php
                    $p += 1;
                    $workerTotalIssueWeight += floatval($da->issue_weight ?: 0);
                    $workerTotalReturnWeight += floatval($lastReturnWeight ?: 0);
                    $workerTotalRequiredWeight += floatval($getdimond->required_weight ?: 0);
                    @endphp
                  </tr>
              <?php }
              } ?>
              @endif
              @endforeach
            <tfoot>
              <tr style="font-weight:bold;">
                <td>Total</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td>{{ number_format($workerTotalIssueWeight, 3) }}</td>
                <td>{{ number_format($workerTotalReturnWeight, 3) }}</td>
                <td>{{ number_format($workerTotalRequiredWeight, 3) }}</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
        @endforeach
        @else
        No Record Found
        @endif
      </div>
    </div>
  </div>
</div><!--End Row-->

@endsection

@section('scriptWorker')
<script>
  $(window).on('load', function() {
    if (typeof $.fn.DataTable === 'undefined') {
      console.error('DataTable is not loaded');
      return;
    }
    <?php if (count($data) > 0) {
      foreach ($worker_detail as $worker): ?>
        console.log($("#exportworkerTable_{{ $worker->id }} tbody tr").length);
        $("#exportworkerTable_{{ $worker->id }}").DataTable({
          dom: 'Blfrtip',
          paging: true,
          lengthChange: true,
          searching: true,
          info: true,
          autoWidth: false,
          buttons: [{
              extend: 'pdfHtml5',
              title: 'Worker Report - {{ $worker->fname }} {{ $worker->lname }}',
              exportOptions: {
                columns: ':visible'
              }
            },
            {
              extend: 'csvHtml5',
              title: 'Worker Report - {{ $worker->fname }} {{ $worker->lname }}',
              exportOptions: {
                columns: ':visible'
              }
            },
            {
              extend: 'excelHtml5',
              title: 'Worker Report - {{ $worker->fname }} {{ $worker->lname }}',
              exportOptions: {
                columns: ':visible'
              }
            }
          ]
        });
    <?php endforeach;
    } ?>
  });
</script>

<script>
  $(document).ready(function() {
    $('#designation').change(function() {
      var designation = $(this).val();
      if (designation == 'all') {
        $('#worker_name').append('<option value="all" selected>ALL</option>');
      } else if (designation && designation != 'all') {
        $.ajax({
          type: 'POST',
          url: '/admin/get-workers',
          data: {
            '_token': '{{ csrf_token() }}',
            'designation': designation,
          },
          success: function(data) {
            $('#worker_name').empty();
            $('#worker_name').append('<option value="">Select worker</option><option value="all">ALL</option>');
            $.each(data, function(key, value) {
              $('#worker_name').append('<option value="' + value.fname + '">' + value.fname + ' ' + value.lname + '</option>');
            });
          }
        });
      } else {
        $('#worker_name').empty();
      }
    });
    $('#category').change(function() {
      var category = $(this).val();
      if (category) {
        $.ajax({
          type: 'POST',
          url: '/admin/get-designation',
          data: {
            '_token': '{{ csrf_token() }}',
            'category': category,
          },
          success: function(data) {
            $('#designation').empty();
            $('#designation').append('<option value="">Select designation</option><option value="all">ALL</option>');
            $.each(data, function(key, value) {
              $('#designation').append('<option value="' + value.name + '">' + value.name + '</option>');
            });
          }
        });
      } else {
        $('#designation').empty();
      }
    });
  });
</script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('myWorkerForm');
    var button1 = document.getElementById('get_list');
    var button2 = document.getElementById('download_list');
    var button3 = document.getElementById('export_excel');

    button1.addEventListener('click', function() {
      if (document.getElementById('start_date').value == '') {
        alert("Enter Start date");
        return false;
      }

      if (document.getElementById('end_date').value == '') {
        alert("Enter End date");
        return false;
      }
      // Change the form action for button 1
      form.action = "{{ route('admin.worker.report') }}";
      // Submit the form
      form.submit();
    });

    button2.addEventListener('click', function() {
      if (document.getElementById('start_date').value == '') {
        alert("Enter Start date");
        return false;
      }

      if (document.getElementById('end_date').value == '') {
        alert("Enter End date");
        return false;
      }
      // Change the form action for button 2
      form.action = "{{ route('generate-worker-pdf') }}";
      // Submit the form
      form.submit();
    });

    button3.addEventListener('click', function() {
      if (document.getElementById('start_date').value == '') {
        alert("Enter Start date");
        return false;
      }

      if (document.getElementById('end_date').value == '') {
        alert("Enter End date");
        return false;
      }
      form.action = "{{ route('generate-worker-excel') }}";
      form.submit();
    });
  });
</script>
@endsection