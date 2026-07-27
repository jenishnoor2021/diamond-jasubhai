<?php

namespace App\Http\Controllers;

use PDF;
use TCPDF;
use Validator;
use Carbon\Carbon;
use App\Models\Daily;
use App\Models\Party;
use App\Models\Dimond;
use App\Models\Repair;
use App\Models\Worker;
use App\Models\Expence;
use App\Models\Process;
use App\Models\Designation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
// use Illuminate\Support\Facades\Response;
use Illuminate\Http\Response;
// use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class AdminExpenceController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $expenses = Expence::orderBy('id', 'DESC')->get();
        return view('admin.expense.index', compact('expenses'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.expense.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'amount' => 'required',
            'date' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        Expence::create($request->all());
        return redirect('admin/expense')->with('success', "Add Record Successfully");
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $expense = Expence::findOrFail($id);
        return view('admin.expense.edit', compact('expense'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required',
            'amount' => 'required',
            'date' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $expense = Expence::findOrFail($id);
        $input = $request->all();
        $expense->update($input);
        return redirect('admin/expense')->with('success', "Update Record Successfully");
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $expense = Expence::findOrFail($id);
        $expense->delete();
        return Redirect::back()->with('success', "Delete Record Successfully");
    }

    public function updateStatus(Request $request)
    {
        $expense = Expence::findOrFail($request->id);
        $expense->update(['status' => $request->status]);
        return Redirect::back()->with('success', "Update Status Successfully");
    }

    public function report(Request $request)
    {
        return view('admin.expense.expense-report');
    }

    public function generatePdf(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required',
            'end_date' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $data = $this->getDataForPdf($startDate, $endDate);

        $pdf = PDF::loadView('admin.expense.expense-pdf-template', compact('data'));

        if ($request->input('action') === 'view') {
            return $pdf->stream('generated-pdf.pdf');
        } elseif ($request->input('action') === 'download') {
            // Session::flash('success', "Download Record Successfully");
            return $pdf->download('generated-pdf.pdf');
        }

        return redirect('/admin/report')->with('error', 'Invalid action');
    }

    private function getDataForPdf($startDate, $endDate)
    {
        $data = Expence::whereDate('date', '>=', $startDate)->whereDate('date', '<=', $endDate)->get();
        return $data;
    }

    public function printSlipe(Request $request, $id)
    {
        $dimond = Dimond::findOrFail($id);
        $dimond->update(['status' => 'Delivered']);

        if ($dimond->delevery_date == '') {
            $dimond->update(['delevery_date' => today()]);
        }

        $get_dimond_detail = Dimond::where('id', $id)->first();
        $data = $get_dimond_detail;

        $pdf = PDF::loadView('admin.expense.your-pdf-view', compact('data'));

        if ($request->input('action') === 'download') {
            return $pdf->download('generated-' . $dimond->dimond_name . '-pdf.pdf');
        }

        return view('admin.expense.your-print-view', ['pdf' => $pdf, 'data' => $data]);

        // $pdf = new TCPDF();
        // $pdf->AddPage();
        // $pdf->SetFont('times', '', 12);
        // $html = view("admin.expense.your-pdf-view", compact('data'));
        // $pdf->writeHTML($html, true, false, true, false, '');
        // return $pdf->Output('generated-' . $dimond->dimond_name . '-pdf.pdf', 'I');
    }

    // public function workerReport(Request $request)
    // {
    //     $designations = Designation::get();
    //     return view('admin.reports.worker_report', compact('designations'));
    // }

    public function workerReport(Request $request)
    {
        $designations = Designation::get();

        $reportData = $this->getWorkerReportData($request);
        $worker_detail = $reportData['worker_detail'];
        $data = $reportData['data'];

        return view('admin.reports.worker_report', compact('designations', 'data', 'worker_detail'));
    }

    private function getWorkerReportData(Request $request)
    {
        $designation = $request->input('designation');
        $worker_name = $request->input('worker_name');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $category = $request->input('category');
        $whichDiamond = $request->input('which_diamond');

        $worker_detail = [];
        $data = [];
        $getdeliverddimonds = [];

        if (!empty($startDate) && !empty($endDate)) {
            if ($category == 'Outter') {
                $getdeliverddimonds = Dimond::whereDate('updated_at', '>=', $startDate)
                    ->whereDate('updated_at', '<=', $endDate)
                    ->pluck('id')
                    ->toArray();
            } elseif ($category != 'Outter') {
                if ($whichDiamond == 'updated_at') {
                    $getdeliverddimonds = Dimond::whereDate($whichDiamond, '>=', $startDate)
                        ->whereDate($whichDiamond, '<=', $endDate)
                        ->pluck('id')
                        ->toArray();
                } elseif ($whichDiamond == 'delevery_date') {
                    $getdeliverddimonds = Dimond::where('status', 'Delivered')
                        ->whereDate($whichDiamond, '>=', $startDate)
                        ->whereDate($whichDiamond, '<=', $endDate)
                        ->pluck('id')
                        ->toArray();
                }
            }
        }

        if (!empty($getdeliverddimonds)) {
            if (!empty($category) && $category != 'all') {
                $categorydesignation = Designation::where('category', $category)->pluck('name')->toArray();
                if ($designation != 'all') {
                    if ($worker_name != 'all') {
                        $worker_detail = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                        $data = Process::whereIn('dimonds_id', $getdeliverddimonds)->where(['designation' => $designation, 'worker_name' => $worker_name])->get();
                    } else {
                        $worker_detail = Worker::where('designation', $designation)->where('is_active', 1)->get();
                        $data = Process::whereIn('dimonds_id', $getdeliverddimonds)->where(['designation' => $designation])->get();
                    }
                } else {
                    $worker_detail = Worker::whereIn('designation', $categorydesignation)->where('is_active', 1)->get();
                    $data = Process::whereIn('dimonds_id', $getdeliverddimonds)->whereIn('designation', $categorydesignation)->get();
                }
            } else {
                if (!empty($designation) && $designation != 'all') {
                    if ($worker_name != 'all') {
                        $worker_detail = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                        $data = Process::whereIn('dimonds_id', $getdeliverddimonds)->where(['designation' => $designation, 'worker_name' => $worker_name])->get();
                    } else {
                        $worker_detail = Worker::where('designation', $designation)->where('is_active', 1)->get();
                        $data = Process::whereIn('dimonds_id', $getdeliverddimonds)->where(['designation' => $designation])->get();
                    }
                } elseif (!empty($startDate) && !empty($endDate)) {
                    $worker_detail = Worker::where('is_active', 1)->get();
                    $data = Process::whereIn('dimonds_id', $getdeliverddimonds)->get();
                }
            }
        }

        return compact('worker_detail', 'data');
    }

    public function generateWorkerPdf(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required',
            'end_date' => 'required',
            'designation' => 'required',
            'worker_name' => 'required',
            'category' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $reportData = $this->getWorkerReportData($request);
        $worker_detail = $reportData['worker_detail'];
        $data = $reportData['data'];
        $worker_name = $request->input('worker_name');

        $pdf = PDF::loadView('admin.reports.worker_pdf_template', compact('data', 'worker_name', 'worker_detail'));
        // Session::flash('success', "Download Record Successfully");
        return $pdf->download('generate-' . $worker_name . '-report.pdf');
    }

    public function generateWorkerExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required',
            'end_date' => 'required',
            'designation' => 'required',
            'worker_name' => 'required',
            'category' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $reportData = $this->getWorkerReportData($request);
        $worker_detail = $reportData['worker_detail'];
        $data = $reportData['data'];
        $category = $request->input('category');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Worker Report');

        $headers = [
            'Sr.',
            'Worker Name',
            'Diamond Name',
            'Diamond Barcode',
            'Party Name',
            'Issue Date',
            'Return Date',
            'Issue Weight',
            'Return Weight',
            'Required Weight',
            'Amount',
            'Shape',
            'Clarity',
            'Color',
            'Cut',
            'Polish',
            'Symmetry',
            'Created Date',
            'Delivery Date',
        ];

        $rowIndex = 1;
        $serial = 1;

        if (empty($worker_detail)) {
            $worker_detail = [(object) ['fname' => 'All', 'lname' => 'Workers']];
        }

        foreach ($worker_detail as $worker) {
            $workerName = trim($worker->fname . ' ' . $worker->lname);

            $sheet->setCellValue("A{$rowIndex}", "Worker: {$workerName}");
            $sheet->mergeCells("A{$rowIndex}:S{$rowIndex}");
            $rowIndex++;
            $sheet->fromArray($headers, null, "A{$rowIndex}");
            $rowIndex++;

            $sectionStart = $rowIndex;
            $sectionSerial = 1;
            $dimondsBarcodeArray = [];
            $sectionIssueTotal = 0;
            $sectionReturnTotal = 0;
            $sectionRequiredTotal = 0;

            foreach ($data as $da) {
                if ($worker->fname != $da->worker_name) {
                    continue;
                }

                $getdimond = Dimond::where('barcode_number', $da->dimonds_barcode)->first();
                $lastrecord = Process::where('dimonds_barcode', $da->dimonds_barcode)
                    ->where('worker_name', $worker->fname)
                    ->latest()
                    ->first();
                $lastReturnWeight = optional($lastrecord)->return_weight;

                $shouldInclude = false;
                if (isset($getdimond) && ($da->price != 0) && ($category == 'Inner')) {
                    $shouldInclude = true;
                } elseif ($category == 'Outter' && !in_array($da->dimonds_barcode, $dimondsBarcodeArray)) {
                    $dimondsBarcodeArray[] = $da->dimonds_barcode;
                    $shouldInclude = true;
                } elseif ($da->price != 0) {
                    $shouldInclude = true;
                }

                if (!$shouldInclude) {
                    continue;
                }

                $diamondName = optional($da->dimonds)->dimond_name ?? $da->dimond_name ?? '';

                $sheet->fromArray([
                    $sectionSerial,
                    $workerName,
                    $diamondName,
                    $da->dimonds_barcode,
                    optional($getdimond->parties)->fname ?? '-',
                    $da->issue_date ? Carbon::parse($da->issue_date)->format('d-m-Y') : '',
                    $da->return_date ? Carbon::parse($da->return_date)->format('d-m-Y') : '',
                    $da->issue_weight,
                    $lastReturnWeight ?? '',
                    optional($getdimond)->required_weight ?? '',
                    $da->price,
                    optional($getdimond)->shape ?? '',
                    optional($getdimond)->clarity ?? '',
                    optional($getdimond)->color ?? '',
                    optional($getdimond)->cut ?? '',
                    optional($getdimond)->polish ?? '',
                    optional($getdimond)->symmetry ?? '',
                    optional($getdimond)->created_at ? Carbon::parse($getdimond->created_at)->format('d-m-Y') : '',
                    optional($getdimond)->delevery_date ? Carbon::parse($getdimond->delevery_date)->format('d-m-Y') : '',
                ], null, "A{$rowIndex}");

                $sectionIssueTotal += floatval($da->issue_weight ?? 0);
                $sectionReturnTotal += floatval($lastReturnWeight ?? 0);
                $sectionRequiredTotal += floatval(optional($getdimond)->required_weight ?? 0);
                $sectionSerial++;
                $rowIndex++;
            }

            if ($rowIndex === $sectionStart) {
                $sheet->setCellValue("A{$rowIndex}", 'No records for this worker.');
                $rowIndex++;
            } else {
                $sheet->setCellValue("A{$rowIndex}", 'Total');
                $sheet->setCellValue("H{$rowIndex}", $sectionIssueTotal);
                $sheet->setCellValue("I{$rowIndex}", $sectionReturnTotal);
                $sheet->setCellValue("J{$rowIndex}", $sectionRequiredTotal);
                $rowIndex++;
            }

            $rowIndex += 2;
        }

        $writer = new Xlsx($spreadsheet);

        if (ob_get_length()) {
            ob_clean();
        }

        ob_start();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="worker_report.xlsx"');

        $writer->save('php://output');
        exit;
    }

    public function workerIssueReport(Request $request)
    {
        $designations = Designation::get();

        $designation = $request->input('designation');
        $worker_name = $request->input('worker_name');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $category = $request->input('category');

        $worker_detail = [];
        $data = [];

        if (isset($startDate) && isset($endDate)) {
            if (isset($category) && $category != 'all') {
                $categorydesignation = Designation::where('category', $category)->pluck('name')->toArray();
                if ($designation != 'all') {
                    if ($worker_name != 'all') {
                        $worker_detail = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation, 'worker_name' => $worker_name])->get();
                    } else {
                        $worker_detail = Worker::where('designation', $designation)->where('is_active', 1)->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation])->get();
                    }
                } else {
                    $worker_detail = Worker::whereIn('designation', $categorydesignation)->where('is_active', 1)->get();
                    $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->whereIn('designation', $categorydesignation)->get();
                }
            } else {
                if (isset($designation) && $designation != 'all') {
                    if ($worker_name != 'all') {
                        $worker_detail = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation, 'worker_name' => $worker_name])->get();
                    } else {
                        $worker_detail = Worker::where('designation', $designation)->where('is_active', 1)->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation])->get();
                    }
                } else {
                    if (isset($startDate) && isset($endDate)) {
                        $worker_detail = Worker::where('is_active', 1)->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->get();
                    }
                }
            }
        }

        // dd($data);

        return view('admin.reports.worker_issue_report', compact('designations', 'data', 'worker_detail'));
    }

    public function generateWorkerIssuePdf(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_date' => 'required',
            'end_date' => 'required',
            'designation' => 'required',
            'worker_name' => 'required',
            'category' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $designation = $request->input('designation');
        $worker_name = $request->input('worker_name');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $category = $request->input('category');

        $worker_detail = [];
        $data = [];

        if (isset($startDate) && isset($endDate)) {
            if (isset($category) && $category != 'all') {
                $categorydesignation = Designation::where('category', $category)->pluck('name')->toArray();
                if ($designation != 'all') {
                    if ($worker_name != 'all') {
                        $worker_detail = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation, 'worker_name' => $worker_name])->get();
                    } else {
                        $worker_detail = Worker::where('designation', $designation)->where('is_active', 1)->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation])->get();
                    }
                } else {
                    $worker_detail = Worker::whereIn('designation', $categorydesignation)->where('is_active', 1)->get();
                    $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->whereIn('designation', $categorydesignation)->get();
                }
            } else {
                if (isset($designation) && $designation != 'all') {
                    if ($worker_name != 'all') {
                        $worker_detail = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation, 'worker_name' => $worker_name])->get();
                    } else {
                        $worker_detail = Worker::where('designation', $designation)->where('is_active', 1)->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->where(['designation' => $designation])->get();
                    }
                } else {
                    if (isset($startDate) && isset($endDate)) {
                        $worker_detail = Worker::where('is_active', 1)->get();
                        $data = Process::whereDate('issue_date', '>=', $startDate)->whereDate('issue_date', '<=', $endDate)->whereNotNull('return_weight')->get();
                    }
                }
            }
        }

        $pdf = PDF::loadView('admin.reports.worker_issue_pdf_template', compact('data', 'worker_name', 'worker_detail'));
        // Session::flash('success', "Download Record Successfully");
        return $pdf->download('generate-' . $worker_name . '-report.pdf');
    }

    public function partyReport(Request $request)
    {
        $partyLists = Party::where('is_active', 1)->get();
        return view('admin.reports.party_report', compact('partyLists'));
    }

    public function partyBill(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'party_id' => 'required',
            'end_date' => 'required',
            'start_date' => 'required',
            'add_gst' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $partyId = $request->input('party_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $getGst = $request->input('add_gst');

        $party = Party::where('id', $partyId)->first();
        $data = Dimond::where(['parties_id' => $partyId, 'status' => 'Delivered'])->whereDate('delevery_date', '>=', $startDate)->whereDate('delevery_date', '<=', $endDate)->get();

        $pdf = PDF::loadView('admin.reports.party_bill_template', compact('data', 'party', 'getGst'));
        // Session::flash('success', "Download Record Successfully");
        return $pdf->download('generate-' . $party->fname . '-report.pdf');
    }

    // Download CSV
    // public function partyBillExcel(Request $request)
    // {
    //     $validator = Validator::make($request->all(), [
    //         'party_id' => 'required',
    //         'end_date' => 'required',
    //         'start_date' => 'required',
    //         'add_gst' => 'required',
    //     ]);

    //     if ($validator->fails()) {
    //         return Redirect::back()->withInput($request->all())->withErrors($validator);
    //     }

    //     $partyId = $request->input('party_id');
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');
    //     $getGst = $request->input('add_gst');

    //     $party = Party::where('id', $partyId)->first();
    //     $data = Dimond::where(['parties_id' => $partyId, 'status' => 'Delivered'])->whereDate('delevery_date', '>=', $startDate)->whereDate('delevery_date', '<=', $endDate)->get();

    //     $spreadsheet = new Spreadsheet();

    //     // Get the active sheet
    //     $sheet = $spreadsheet->getActiveSheet();

    //     $title = 'HR DIAMONDS';
    //     $titleCell = 'A1:M1';
    //     $sheet->setCellValue('A1', $title);
    //     $sheet->mergeCells($titleCell);
    //     $style = [
    //         'font' => ['bold' => true],
    //         'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
    //     ];
    //     $sheet->getStyle($titleCell)->applyFromArray($style);

    //     // Add data to the sheet (example data)
    //     $sheet->setCellValue('A2', 'Sr.');
    //     $sheet->setCellValue('B2', 'Stone Id');
    //     $sheet->setCellValue('C2', 'RW');
    //     $sheet->setCellValue('D2', 'PW');
    //     $sheet->setCellValue('E2', 'SHP');
    //     $sheet->setCellValue('F2', 'CL');
    //     $sheet->setCellValue('G2', 'PRT');
    //     $sheet->setCellValue('H2', 'CUT');
    //     $sheet->setCellValue('I2', 'PL');
    //     $sheet->setCellValue('J2', 'STN');
    //     $sheet->setCellValue('K2', 'GIW');
    //     $sheet->setCellValue('L2', 'Amount');
    //     $sheet->setCellValue('M2', 'Created');

    //     $excelData = [];

    //     $sum = $sgst = $cgst = 0;
    //     foreach ($data as $key => $da) {
    //         $process = Process::where(['designation' => 'Grading', 'dimonds_id' => $da->id])->first();
    //         $ghishiIssue = Process::where([
    //             'designation' => 'GHISHI',
    //             'dimonds_id' => $da->id
    //         ])->first();
    //         $gIssueWeight = $ghishiIssue ? $ghishiIssue->issue_weight : '-';
    //         // Populate your data here
    //         $excelData[] = [
    //             $key + 1,
    //             $da->dimond_name,
    //             $da->weight,
    //             isset($process->return_weight) ? $process->return_weight : '',
    //             isset($da->shape) ? $da->shape : '',
    //             isset($process->r_clarity) ? $process->r_clarity : '',
    //             isset($process->r_color) ? $process->r_color : '',
    //             isset($process->r_cut) ? $process->r_cut : '',
    //             isset($process->r_polish) ? $process->r_polish : '',
    //             isset($process->r_symmetry) ? $process->r_symmetry : '',
    //             $gIssueWeight,
    //             $da->amount,
    //             $da->created_at,
    //         ];
    //         $sum += $da->amount;
    //     }

    //     $excelData[] = ['', '', '', '', '', '', '', '', '', '', 'Total =', $sum, ''];
    //     if ($getGst == 'gst') {
    //         $sgst = ($sum * 1.5) / 100;
    //         $cgst = ($sum * 1.5) / 100;
    //         $excelData[] = ['', '', '', '', '', '', '', '', '', '', 'SGST (1.5 %) =', $sgst, ''];
    //         $excelData[] = ['', '', '', '', '', '', '', '', '', '', 'CGST (1.5 %) =', $cgst, ''];
    //     } else {
    //     }
    //     $excelData[] = ['', '', '', '', '', '', '', '', '', '', 'Final Amount =', $sum + $sgst + $cgst, ''];

    //     $rowIndex = 3;
    //     // Add data rows
    //     foreach ($excelData as $row) {
    //         $columnIndex = 1;
    //         foreach ($row as $value) {
    //             $sheet->setCellValueByColumnAndRow($columnIndex, $rowIndex, $value);
    //             $columnIndex++;
    //         }
    //         $rowIndex++;
    //     }

    //     $writer = new Csv($spreadsheet);

    //     if (ob_get_length()) {
    //         ob_clean();
    //     }

    //     ob_start(); // Start clean output

    //     // Set headers before output
    //     header('Content-Type: text/csv');
    //     header('Content-Disposition: attachment; filename="party_bill.csv"');
    //     header('Cache-Control: max-age=0');

    //     // Write the file directly to output
    //     $writer->save('php://output');
    //     exit;

    //     // $writer = new Csv($spreadsheet);

    //     // $headers = [
    //     //     'Content-Type' => 'text/csv',
    //     //     'Content-Disposition' => 'attachment; filename="example.csv"',
    //     // ];

    //     // return new Response($writer->save('php://output'), 200, $headers);
    // }

    // Download Xlsx
    public function partyBillExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'party_id' => 'required',
            'end_date' => 'required',
            'start_date' => 'required',
            'add_gst' => 'required',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withInput($request->all())->withErrors($validator);
        }

        $partyId = $request->input('party_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $getGst = $request->input('add_gst');

        $party = Party::where('id', $partyId)->first();
        $data = Dimond::where(['parties_id' => $partyId, 'status' => 'Delivered'])->whereDate('delevery_date', '>=', $startDate)->whereDate('delevery_date', '<=', $endDate)->get();

        $spreadsheet = new Spreadsheet();

        // Get the active sheet
        $sheet = $spreadsheet->getActiveSheet();

        $title = 'HR DIAMONDS';
        $titleCell = 'A1:N1';
        $sheet->setCellValue('A1', $title);
        $sheet->mergeCells($titleCell);
        $style = [
            'font' => ['bold' => true],
            'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
        ];
        $sheet->getStyle($titleCell)->applyFromArray($style);

        $sheet->fromArray([
            'Sr.',
            'Stone Id',
            'RW',
            'PW',
            'SHP',
            'CL',
            'PRT',
            'CUT',
            'PL',
            'STN',
            'GIW',
            'Amount',
            'Delivery',
            'Created'
        ], null, 'A2');

        $excelData = [];

        $sum = $sgst = $cgst = 0;
        $rowIndex = 3;
        foreach ($data as $key => $da) {
            $process = Process::where(['designation' => 'Grading', 'dimonds_id' => $da->id])->first();
            $ghishiIssue = Process::where([
                'designation' => 'GHISHI',
                'dimonds_id' => $da->id
            ])->first();
            $gIssueWeight = $ghishiIssue ? $ghishiIssue->issue_weight : '-';

            $deliveryDate = !empty($da->delevery_date)
                ? Carbon::parse($da->delevery_date)->format('d-m-Y')
                : '-';

            $sheet->fromArray([
                $key + 1,
                $da->dimond_name,
                $da->weight,
                $process->return_weight ?? '',
                $da->shape ?? '',
                $process->r_clarity ?? '',
                $process->r_color ?? '',
                $process->r_cut ?? '',
                $process->r_polish ?? '',
                $process->r_symmetry ?? '',
                $gIssueWeight,
                $da->amount,
                $deliveryDate,
                Carbon::parse($da->created_at)->format('d-m-Y H:i:s'),
            ], null, "A{$rowIndex}");

            $sum += $da->amount;
            $rowIndex++;
        }

        // Totals Row
        $sheet->mergeCells("A{$rowIndex}:K{$rowIndex}");
        $sheet->setCellValue("A{$rowIndex}", 'Total ');
        $sheet->setCellValue("L{$rowIndex}", $sum);
        $sheet->getStyle("A{$rowIndex}:N{$rowIndex}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT
            ],
        ]);
        $rowIndex++;


        if ($getGst == 'gst') {
            $sgst = ($sum * 1.5) / 100;
            $cgst = ($sum * 1.5) / 100;

            $sheet->mergeCells("A{$rowIndex}:K{$rowIndex}");
            $sheet->setCellValue("A{$rowIndex}", 'SGST (1.5 %) ');
            $sheet->setCellValue("L{$rowIndex}", $sgst);
            $sheet->getStyle("A{$rowIndex}:N{$rowIndex}")->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT
                ],
            ]);
            $rowIndex++;

            $sheet->mergeCells("A{$rowIndex}:K{$rowIndex}");
            $sheet->setCellValue("A{$rowIndex}", 'CGST (1.5 %) ');
            $sheet->setCellValue("L{$rowIndex}", $cgst);
            $sheet->getStyle("A{$rowIndex}:N{$rowIndex}")->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => [
                    'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT
                ],
            ]);
            $rowIndex++;
        }

        $sheet->mergeCells("A{$rowIndex}:K{$rowIndex}");
        $sheet->setCellValue("A{$rowIndex}", 'Final Amount ');
        $sheet->setCellValue("L{$rowIndex}", $sum + $sgst + $cgst);
        $sheet->getStyle("A{$rowIndex}:N{$rowIndex}")->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT
            ],
        ]);


        $writer = new Xlsx($spreadsheet);

        if (ob_get_length()) {
            ob_clean();
        }

        ob_start(); // Start clean output

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="party_bill.xlsx"');

        // Write the file directly to output
        $writer->save('php://output');
        exit;
    }

    public function partyFilter(Request $request)
    {
        $partyLists = Party::where('is_active', 1)->get();
        $partyId = $request->input('party_id');
        $status = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        // $outerProcess = $request->input('process');
        $dimondsQuery = Dimond::query();
        if (isset($partyId) && $partyId != 'All') {
            $dimondsQuery->where('parties_id', $partyId);
            $partyLists = Party::where('id', $partyId)->where('is_active', 1)->get();
        }

        if (!empty($status)) {
            $dimondsQuery->whereIn('status', $status);
        }
        // if (isset($startDate)) {
        //     if (isset($endDate)) {
        //         // If both start and end dates are provided
        //         $dimondsQuery->whereDate('delevery_date', '>=', $startDate)->whereDate('delevery_date', '<=', $endDate);
        //     } else {
        //         // If only start date is provided
        //         $dimondsQuery->where('delevery_date', '>=', $startDate);
        //     }
        // }

        if (isset($startDate)) {
            $dimondsQuery->where(function ($query) use ($startDate, $endDate) {
                if (isset($endDate)) {
                    // If both start and end dates are provided
                    $query->where(function ($q) use ($startDate, $endDate) {
                        $q->where(function ($subQuery) use ($startDate, $endDate) {
                            $subQuery->whereDate('delevery_date', '>=', $startDate)
                                ->whereDate('delevery_date', '<=', $endDate);
                        })->orWhere(function ($subQuery) use ($startDate, $endDate) {
                            $subQuery->whereNull('delevery_date')
                                ->whereDate('created_at', '>=', $startDate)
                                ->whereDate('created_at', '<=', $endDate);
                        });
                    });
                } else {
                    // If only start date is provided
                    $query->whereDate('delevery_date', '>=', $startDate)
                        ->orWhere(function ($subQuery) use ($startDate) {
                            $subQuery->whereNull('delevery_date')
                                ->whereDate('created_at', '>=', $startDate);
                        });
                }
            });
        }

        $dimonds = $partyId ? $dimondsQuery->get() : [];

        return view('admin.reports.party_filter', compact('partyLists', 'dimonds'));
    }

    public function partyGetProcessDiamond(Request $request)
    {
        $partyLists = Party::where('is_active', 1)->get();
        $designationLists = Designation::get();

        $partyId = $request->input('party_id');
        // $status = $request->input('status');
        $applyDateOn = $request->input('apply_date_on');
        $designation = $request->input('designation');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $dimondsQuery = Dimond::query();
        if (isset($partyId) && $partyId != 'All') {
            $dimondsQuery->where('parties_id', $partyId);
        }

        // if (!empty($status)) {
        //     $dimondsQuery->whereIn('status', $status);
        // }
        $dateColumn = 'created_at';
        if (!empty($applyDateOn)) {
            $dimondsQuery->where('status', $applyDateOn);
            if ($applyDateOn === 'Delivered') {
                $dateColumn = 'delevery_date';
            }
        }

        if (isset($startDate)) {
            $dimondsQuery->whereDate($dateColumn, '>=', $startDate);
        }

        if (isset($endDate)) {
            $dimondsQuery->whereDate($dateColumn, '<=', $endDate);
        }

        if (!empty($designation)) {
            // Assumes you have a relation `processes()` in Dimond model
            $dimondsQuery->whereHas('processes', function ($q) use ($designation) {
                $q->where('designation', $designation);
            });
        }

        $dimonds = $partyId ? $dimondsQuery->get() : [];

        return view('admin.reports.party_get_process_diamond', compact('partyLists', 'dimonds', 'designationLists'));
    }

    public function repair(Request $request, $id)
    {
        // $check_exist = Repair::where('dimonds_id', $id)->get();
        $dimond = Dimond::where('id', $id)->first();
        $daily = Daily::where('barcode', $dimond->barcode_number)->first();

        // if (count($check_exist) == 0) {
        Repair::create([
            'dimonds_id' => $id,
        ]);
        $dimond->update(['status' => 'Processing']);
        // }

        if (!isset($daily)) {
            Daily::create([
                'dimonds_id' => $id,
                'barcode' => $dimond->barcode_number,
                'stage' => 'No',
                'status' => 0,
            ]);
        }

        return redirect()->back();
    }

    public function summary(Request $request)
    {
        $partyLists = Party::where('is_active', 1)->get();
        $partyes = [];

        $partyId = $request->input('party_id');

        // $dimondsQuery = Dimond::query();
        $partyes = Party::query();
        if (isset($partyId) && $partyId != 'All') {
            $partyes->where('id', $partyId);
        }

        // $partyes = $partyId ? $partyes : $partyLists;
        $partyes = $partyes->where('is_active', 1)->get();

        return view('admin.reports.summary', compact('partyLists', 'partyes'));
    }

    public function summaryExport(Request $request)
    {

        $partyLists = Party::where('is_active', 1)->get();
        $partyes = [];

        $partyId = $request->input('party_id');

        // $dimondsQuery = Dimond::query();
        $partyes = Party::query();
        if (isset($partyId) && $partyId != 'All') {
            $partyes->where('id', $partyId);
        }

        // $partyes = $partyId ? $partyes : $partyLists;
        $partyes = $partyes->where('is_active', 1)->get();

        $pdf = PDF::loadView('admin.reports.summary_template', compact('partyLists', 'partyes'));

        return $pdf->download('summary-report.pdf');
    }

    // public function workerSummary(Request $request)
    // {
    //     $designations = Designation::get();
    //     $workerLists = Worker::get();
    //     $workers = [];

    //     $workerId = $request->input('worker_name');
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');

    //     $workers = Worker::query();
    //     if (isset($workerId) && $workerId != 'All') {
    //         $workers = $workers->where('fname', $workerId)->get();
    //     } else {
    //         $workers = $workers->get();
    //         return view('admin.reports.workersummaryAll', compact('workerLists', 'workers', 'designations'));
    //     }

    //     return view('admin.reports.workersummary', compact('workerLists', 'workers', 'designations'));
    // }

    public function workerSummary(Request $request)
    {
        $designations = Designation::get();
        $workerLists = Worker::where('is_active', 1)->get();
        $workers = [];

        $designation = $request->input('designation');
        $worker_name = $request->input('worker_name');
        $category = $request->input('category');

        if (isset($category) && $category != 'all') {
            $categorydesignation = Designation::where('category', $category)->pluck('name')->toArray();
            if (isset($designation) && $designation != 'all') {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('designation', $designation)->where('is_active', 1)->get();
                }
            } else {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::whereIn('designation', $categorydesignation)->where('fname', $worker_name)->where('is_active', 1)->get();
                } else {
                    $workers = Worker::whereIn('designation', $categorydesignation)->where('is_active', 1)->get();
                    return view('admin.reports.workersummaryAll', compact('workerLists', 'workers', 'designations'));
                }
            }
        } else if (isset($category) && $category == 'all') {
            if (isset($designation) && $designation != 'all') {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('designation', $designation)->where('is_active', 1)->get();
                }
            } else {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('is_active', 1)->get();
                    return view('admin.reports.workersummaryAll', compact('workerLists', 'workers', 'designations'));
                }
            }
        }

        return view('admin.reports.workersummary', compact('workerLists', 'workers', 'designations'));
    }

    // public function workerSummaryExport(Request $request)
    // {

    //     $workerLists = Worker::get();
    //     $workers = [];
    //     $designations = Designation::get();

    //     $workerId = $request->input('worker_name');
    //     $startDate = $request->input('start_date');
    //     $endDate = $request->input('end_date');

    //     $workers = Worker::query();
    //     if (isset($workerId) && $workerId != 'All') {
    //         $workers = $workers->where('fname', $workerId)->get();
    //     } else {
    //         $workers = $workers->get();
    //     }

    //     $pdf = PDF::loadView('admin.reports.worker_summary_template', compact('workerLists', 'workers', 'designations'));

    //     return $pdf->download('worker-summary-report.pdf');
    // }

    public function workerSummaryExport(Request $request)
    {

        $designations = Designation::get();
        $workerLists = Worker::where('is_active', 1)->get();
        $workers = [];

        $designation = $request->input('designation');
        $worker_name = $request->input('worker_name');
        $category = $request->input('category');

        if (isset($category) && $category != 'all') {
            $categorydesignation = Designation::where('category', $category)->pluck('name')->toArray();
            if (isset($designation) && $designation != 'all') {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('designation', $designation)->where('is_active', 1)->get();
                }
            } else {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::whereIn('designation', $categorydesignation)->where('fname', $worker_name)->where('is_active', 1)->get();
                }
                if (isset($worker_name) && $worker_name == 'all') {
                    $workers = Worker::whereIn('designation', $categorydesignation)->where('is_active', 1)->get();
                    // return view('admin.reports.workersummaryAll', compact('workerLists', 'workers', 'designations'));
                }
            }
        } else if (isset($category) && $category == 'all') {
            if (isset($designation) && $designation != 'all') {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('designation', $designation)->where('is_active', 1)->get();
                }
            } else {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['fname' => $worker_name, 'is_active' => 1])->get();
                }
                if (isset($worker_name) && $worker_name == 'all') {
                    $workers = Worker::where('is_active', 1)->get();
                    // return view('admin.reports.workersummaryAll', compact('workerLists', 'workers', 'designations'));
                }
            }
        }

        $pdf = PDF::loadView('admin.reports.worker_summary_template', compact('workerLists', 'workers', 'designations'));

        return $pdf->download('worker-summary-report.pdf');
    }


    public function workerSlip(Request $request)
    {
        $designations = Designation::where('category', 'Outter')->get();
        $designa = Designation::where('category', 'Outter')->pluck('name')->toArray();
        $workerLists = Worker::whereIN('designation', $designa)->where('is_active', 1)->get();
        $workers = [];

        $designation = $request->input('designation');
        $worker_name = $request->input('worker_name');
        $category = $request->input('category');

        if (isset($category) && $category != 'all') {
            $categorydesignation = Designation::where('category', $category)->pluck('name')->toArray();
            if (isset($designation) && $designation != 'all') {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('designation', $designation)->where('is_active', 1)->get();
                }
            } else {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::whereIn('designation', $categorydesignation)->where('fname', $worker_name)->where('is_active', 1)->get();
                } else {
                    $workers = Worker::whereIn('designation', $categorydesignation)->where('is_active', 1)->get();
                }
            }
        } else if (isset($category) && $category == 'all') {
            if (isset($designation) && $designation != 'all') {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['designation' => $designation, 'fname' => $worker_name, 'is_active' => 1])->get();
                } else {
                    $workers = Worker::where('designation', $designation)->where('is_active', 1)->get();
                }
            } else {
                if (isset($worker_name) && $worker_name != 'all') {
                    $workers = Worker::where(['fname' => $worker_name])->where('is_active', 1)->get();
                } else {
                    $workers = Worker::where('is_active', 1)->get();
                }
            }
        }

        return view('admin.reports.workerslip', compact('workerLists', 'workers', 'designations'));
    }

    public function generateSlipPdf(Request $request)
    {
        $selectedRows = $request->input('selectedIds');
        $selectedIds = explode(',', $selectedRows);
        $workerprocess = [];
        $worker_name = $request->input('worker_name');

        if (!empty($selectedRows)) {
            // Loop through each selected row
            foreach ($selectedIds as $selectedRow) {
                // Fetch data from the database based on the ID
                $process = Process::findOrFail($selectedRow);
                $dimond = Dimond::where('barcode_number', $process->dimonds_barcode)->first();

                // Add the processed data to the array
                $workerprocess[] = [
                    'dimond_name' => $dimond->dimond_name,
                    'barcode_number' => $dimond->barcode_number,
                    'issue_date' => Carbon::parse($process->issue_date)->format('d-m-Y'),
                    'issue_weight' => $process->issue_weight,
                ];
            }
            // Generate PDF using selected rows data
            $pdf = PDF::loadView('admin.reports.slip_template', ['workerprocess' => $workerprocess, 'worker_name' => $worker_name]);

            // Return the PDF as a download
            return $pdf->download('selected_slip_data.pdf');
        }

        return redirect()->back()->with('error', "Please select Ids");
    }

    public function diamondSlip(Request $request)
    {

        $partyLists = Party::where('is_active', 1)->get();
        $partyId = $request->input('party_id');
        $status = ['Delivered'];
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $dimondsQuery = Dimond::query();
        if ($partyId) {
            $party_name = Party::where('id', $partyId)->first();
        }
        if (isset($partyId)) {
            if ($partyId == 'All') {
            } else {
                $dimondsQuery->where('parties_id', $partyId);
            }
        }
        if (!empty($status)) {
            $dimondsQuery->whereIn('status',  $status);
        }
        if (isset($startDate)) {
            if (isset($endDate)) {
                $dimondsQuery->whereDate('delevery_date', '>=', $startDate)->whereDate('delevery_date', '<=', $endDate);
            } else {
                $dimondsQuery->where('delevery_date', '>=', $startDate);
            }
        }

        $dimonds = $partyId ? $dimondsQuery->get() : [];

        return view('admin.reports.diamondslip', compact('partyLists', 'dimonds'));
    }

    public function diamondSlipPdf(Request $request)
    {

        $selectedRows = $request->input('selectedIds');
        $selectedIds = explode(',', $selectedRows);
        $process = [];
        $party = Party::where('id', $request->input('parties_id'))->first();
        $party_name = $party->fname;

        if (!empty($selectedRows)) {

            foreach ($selectedIds as $selectedRow) {
                // Fetch data from the database based on the ID
                $dimond = Dimond::where('id', $selectedRow)->first();

                // Add the processed data to the array
                $process[] = [
                    'dimond_name' => $dimond->dimond_name,
                    'barcode_number' => $dimond->barcode_number,
                    'weight' => $dimond->weight,
                    'required_weight' => $dimond->required_weight,
                    'shape' => $dimond->shape,
                    'clarity' => $dimond->clarity,
                    'color' => $dimond->color,
                    'cut' => $dimond->cut,
                    'polish' => $dimond->polish,
                    'symmetry' => $dimond->symmetry,
                    'created_at' => $dimond->created_at,
                    'delivery_date' => Carbon::parse($dimond->delevery_date)->format('d-m-Y'),
                ];
            }

            // Generate PDF using selected rows data
            $pdf = PDF::loadView('admin.reports.party_slip_template', ['process' => $process, 'party_name' => $party_name]);

            return $pdf->download('party_slip.pdf');
        }

        return redirect()->back()->with('error', "Please select Ids");
    }

    public function hrExport(Request $request)
    {
        $partyLists = Party::where('is_active', 1)->get();
        return view('admin.reports.hr_report', compact('partyLists'));
    }

    public function hrExportPDF(Request $request)
    {

        $partyId = $request->input('party_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $party = Party::where('id', $partyId)->first();
        $data = Dimond::where(['parties_id' => $partyId, 'status' => 'Delivered'])->whereDate('delevery_date', '>=', $startDate)->whereDate('delevery_date', '<=', $endDate)->get();

        $pdf = PDF::loadView('admin.reports.hr_slip_template', compact('data', 'party'));
        // Session::flash('success', "Download Record Successfully");
        return $pdf->download('generate-' . $party->fname . '-report.pdf');
    }

    public function addDiamondList(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $data = [];

        if (isset($startDate) && isset($endDate)) {
            $data = Dimond::whereDate('created_at', '>=', $startDate)->whereDate('created_at', '<=', $endDate)->get();
        }
        return view('admin.reports.adddimondlist', compact('data'));
    }

    public function diamondPrintList(Request $request)
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $data = [];

        if (isset($startDate) && isset($endDate)) {
            $data = Dimond::whereDate('created_at', '>=', $startDate)->whereDate('created_at', '<=', $endDate)->get();
        }
        return view('admin.dimond.dimondprintlist', compact('data'));
    }

    public function downloadPDF(Request $request)
    {
        $request->validate([
            'selected_diamonds' => 'required|array',
            'selected_diamonds.*' => 'exists:dimonds,id',
        ], [
            'selected_diamonds.required' => 'Please select at least one diamond to download.',
            'selected_diamonds.*.exists' => 'One or more of the selected diamonds do not exist.',
        ]);
        // Get selected diamond IDs
        $selectedDiamonds = $request->input('selected_diamonds');

        // Fetch selected diamonds data
        $data = Dimond::whereIn('id', $selectedDiamonds)->get();

        return view('admin.dimond.printSlip', compact('data'));

        // $pdf = PDF::loadView('admin.dimond.printSlip', compact('data'));

        // return $pdf->download('barcodes-list.pdf');
    }

    public function getProcessDetails(Request $request)
    {
        $dimondId = $request->input('dimond_id');
        $barcode = $request->input('barcode_number');

        $processes = Process::where([
            'dimonds_barcode' => $barcode,
            'dimonds_id' => $dimondId
        ])->get();

        return view('partials.process_details_modal', compact('processes'))->render();
    }
}
