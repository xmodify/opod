@extends('layouts.app')

@section('title', 'Dashboard Operation | ' . config('app.app_abbr', 'YSOPOD'))

@push('styles')
<style>
  /* === Table Styling === */
  .custom-table {
    border-collapse: separate !important;
    border-spacing: 0 !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05) !important;
  }
  .custom-table thead th {
    font-weight: 700 !important;
    text-align: center !important;
    vertical-align: middle !important;
    padding: 10px 8px !important;
    font-size: 0.85rem !important;
  }
  .custom-table tbody td {
    padding: 8px !important;
    font-size: 0.85rem !important;
    color: #444 !important;
  }
  .custom-table tbody tr:hover {
    background-color: #f8fbff !important;
  }
  
  /* Header Color Groups */
  .th-purple { background: #f3e5f5 !important; color: #4a148c !important; }
  .th-grey { background: #f5f5f5 !important; color: #424242 !important; }
  
  .tr-total {
    background: #f1f8ff !important;
    font-weight: 800 !important;
    border-top: 2px solid #8b5cf6 !important;
  }

  .card-hover {
    transition: all 0.3s ease-in-out;
  }
  .card-hover:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
  }

  /* Summary Card (Crisp White + Purple Border) */
  .card-theme-op {
    background: #ffffff !important;
    border: 1px solid var(--glass-bd) !important;
    border-left: 6px solid #8b5cf6 !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05) !important;
  }

  /* Minimal Style Chart Card */
  .card.card-chart-purple {
    border-top: 4px solid #8b5cf6 !important;
    background: #ffffff;
    box-shadow: 0 4px 15px rgba(0,0,0,0.04);
  }

  /* การ์ดสรุปวันนี้: มุมโค้งมน (แถบสีซ้ายโค้งตามมุม) */
  #summary-operation .card { border-radius: 20px !important; overflow: hidden; }

  /* สีประจำ รพ. (กำหนดผ่านตัวแปร --hc / --hbg / --htx ที่ตัวการ์ดหรือแท็บ) */
  .card-hosp { background: linear-gradient(135deg, var(--hbg) 0%, #ffffff 100%); border-left: 6px solid var(--hc) !important; }
  .text-hosp { color: var(--htx) !important; }
  .th-hosp { background: var(--hbg) !important; color: var(--htx) !important; }
  .tr-total-hosp { background: var(--hbg) !important; font-weight: 800 !important; border-top: 2px solid var(--hc) !important; }
  .nav-pills .nav-link.hosp-tab.active {
    background: linear-gradient(135deg, var(--hbg) 0%, #ffffff 100%) !important;
    border-left: 5px solid var(--hc) !important;
    color: var(--htx) !important;
    box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08) !important;
  }
</style>
@endpush

@section('content')

  <!-- HERO -->
  <header class="py-4">
    <div class="container-fluid">      
        <div class="row g-4 align-items-center">
          <div class="col-lg-7">          
            <div class="d-flex align-items-center gap-3">
              <div class="rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: rgba(139, 92, 246, 0.1); border: 1px solid rgba(139, 92, 246, 0.2);">
                <i class="fa-solid fa-heart-pulse fs-4" style="color: #8b5cf6;"></i>
              </div>
              <div>
                <h4 class="fw-bold mb-1" style="color: #1e293b;">ข้อมูลการผ่าตัด (Operation)</h4>
                <p class="text-secondary small mb-0"><i class="fa-solid fa-square-poll-vertical text-green me-1"></i>{{ config('app.province_name_en', 'Yasothon') }} One Province One Data</p>
              </div>
            </div>          
          </div>
          {{-- ขวาสุด: วันที่ + ปุ่มโหลดใหม่ --}}
          <div class="col-lg-5 d-flex justify-content-lg-end align-items-center gap-3">
            <span class="text-secondary small fw-medium">
                วันที่ {{ \Carbon\Carbon::now()->locale('th')->isoFormat('D MMM YYYY เวลา H:mm') }} น.
            </span>
            <button type="button" class="btn btn-sm btn-glass-action" onclick="location.reload();">
              <i class="bi bi-arrow-clockwise"></i> โหลดใหม่
            </button>
          </div>
        </div>
    </div>
  </header>

  @php
    $fmtInt   = fn($n) => number_format((int)($n ?? 0));
    // สีประจำ รพ. วนตามลำดับใน hospital_config: [เส้น/จุดเด่น, พื้นอ่อน, ตัวอักษร]
    $hospPalette = [
      ['#8b5cf6', '#f5f3ff', '#7c3aed'], ['#06b6d4', '#ecfeff', '#0891b2'], ['#ec4899', '#fdf2f8', '#db2777'],
      ['#f59e0b', '#fef3c7', '#d97706'], ['#3b82f6', '#eff6ff', '#2563eb'], ['#10b981', '#ecfdf5', '#059669'],
      ['#f43f5e', '#fff1f2', '#e11d48'], ['#14b8a6', '#f0fdfa', '#0f766e'], ['#84cc16', '#f7fee7', '#4d7c0f'],
    ];
    $hospColor = [];
    foreach (array_keys($hospitalData) as $i => $code) {
      $hospColor[$code] = $hospPalette[$i % count($hospPalette)];
    }
    $hospVars = function ($code) use ($hospColor) {
      $c = $hospColor[$code] ?? ['#8b5cf6', '#f5f3ff', '#7c3aed'];
      return "--hc: {$c[0]}; --hbg: {$c[1]}; --htx: {$c[2]};";
    };
  @endphp

  @include('layouts.partials.dashboard_zones')
  <div class="zone zone-now">
    <div class="zone-head d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-signal me-2"></i>สถานการณ์วันนี้</h5>
    </div>
  <!-- สรุปการผ่าตัดวันนี้ (รวม + ราย รพ.) -->
  <section id="summary-operation" class="pb-2">
    <div class="container-fluid">
      <div class="row g-3">
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
          <div class="card card-theme-op p-3 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <h6 class="mb-0 fw-bold text-dark">ผ่าตัดรวมทั้งหมดวันนี้</h6>
              <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background-color: rgba(71, 85, 105, 0.1);">
                <i class="fa-solid fa-square-poll-vertical fs-4 text-dark"></i>
              </div>
            </div>
            <div class="text-start">
              <div class="small text-secondary">เคสผ่าตัดวันนี้</div>
              <div class="fw-bold text-dark" style="font-size:1.5rem;">{{ $fmtInt($visit_operation ?? 0) }}</div>
            </div>
          </div>
        </div>

        @foreach($hospitalSummary as $h)
        <div class="col-12 col-sm-6 col-md-4 col-xl-3">
          <div class="card card-hosp card-hover p-3 h-100" style="{{ $hospVars($h->hospcode) }}">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <h6 class="mb-0 fw-bold text-hosp">{{ $h->hospname }}</h6>
              <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background-color: rgba(0,0,0,0.03);">
                <i class="fa-solid fa-kit-medical fs-4 text-hosp"></i>
              </div>
            </div>
            <div class="d-flex align-items-end justify-content-between">
              <div class="text-start">
                <div class="small text-secondary">เคสผ่าตัดวันนี้</div>
                <div class="fw-bold text-hosp" style="font-size:1.5rem;">{{ number_format($h->visit_operation) }}</div>
              </div>
              <div class="text-end">
                <small class="text-muted" style="font-size: 0.75rem;">
                  Update:<br>
                  {{ $h->last_updated_at ? \Carbon\Carbon::parse($h->last_updated_at)->locale('th')->isoFormat('D MMM YYYY H:mm') . ' น.' : 'ยังไม่มีข้อมูลส่ง' }}
                </small>
              </div>
            </div>
          </div>
        </div>
        @endforeach
      </div>
    </div>
  </section>

  </div>{{-- จบโซนวันนี้ --}}

  <div class="zone zone-history" id="history">
    {{-- เลือกปีงบประมาณ --}}
    <form method="POST" action="{{ url('web/operation') }}#history" enctype="multipart/form-data" class="zone-head d-flex flex-wrap justify-content-between align-items-center gap-2">
      @csrf
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-chart-column me-2"></i>รายงานย้อนหลัง<small class="fw-normal ms-2">ข้อมูลจำแนกรายโรงพยาบาล</small></h5>
      <div class="zone-filter">
        <label><i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
          <select class="form-select" name="budget_year" aria-label="ปีงบประมาณ">
            @foreach ($budget_year_select as $row)
              <option value="{{ $row->LEAVE_YEAR_ID }}" {{ (int) $budget_year === (int) $row->LEAVE_YEAR_ID ? 'selected' : '' }}>{{ $row->LEAVE_YEAR_NAME }}</option>
            @endforeach
          </select>
        </label>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>{{ __('ค้นหา') }}</button>
      </div>
    </form>

  @php
    $cmpNames = [];
    foreach ($hospitalData as $code => $d) {
      $cmpNames[$code] = preg_replace('/^(โรงพยาบาลสมเด็จพระยุพราช|โรงพยาบาล)/u', 'รพ.', $d['hospname']);
    }
    $cmpSeries = collect($hospitalData)->map(fn($d) => $d['operation'])->all();
    $cmpTitle = 'เทียบการผ่าตัดราย รพ. ปีงบประมาณ ' . ($budget_year_select->firstWhere('LEAVE_YEAR_ID', $budget_year)->LEAVE_YEAR_NAME ?? $budget_year);
    // คอลัมน์ = เดือนที่มีข้อมูล เรียงตามปี/เดือนจริง (label เช่น 'ต.ค. 68')
    $cmpMonthNo = ['ม.ค.' => 1, 'ก.พ.' => 2, 'มี.ค.' => 3, 'เม.ย.' => 4, 'พ.ค.' => 5, 'มิ.ย.' => 6, 'ก.ค.' => 7, 'ส.ค.' => 8, 'ก.ย.' => 9, 'ต.ค.' => 10, 'พ.ย.' => 11, 'ธ.ค.' => 12];
    $cmpLabels = [];
    foreach ($cmpSeries as $records) {
      foreach ($records as $r) {
        $cmpLabels[$r->month] = true;
      }
    }
    $cmpLabels = array_keys($cmpLabels);
    usort($cmpLabels, function ($a, $b) use ($cmpMonthNo) {
      [$ma, $ya] = array_pad(explode(' ', $a), 2, 0);
      [$mb, $yb] = array_pad(explode(' ', $b), 2, 0);
      return [(int) $ya, $cmpMonthNo[$ma] ?? 0] <=> [(int) $yb, $cmpMonthNo[$mb] ?? 0];
    });
    $cmpColumns = [];
    foreach ($cmpLabels as $label) {
      $cmpColumns[$label] = ['label' => $label];
    }
    $cmpColumns['__total'] = ['label' => 'รวม'];
    $cmpRows = [];
    foreach ($cmpSeries as $code => $records) {
      $sum = 0;
      foreach ($records as $r) {
        $cmpRows[$code][$r->month] = (int) $r->visit_operation;
        $sum += (int) $r->visit_operation;
      }
      $cmpRows[$code]['__total'] = $sum;
    }
    $cmpId = 'operationCompare';
    $cmpNote = '';
    $cmpBtnText = '<i class="fa-solid fa-file-excel me-1"></i> Excel';
    $cmpBtnClass = 'btn btn-sm btn-success rounded-pill px-3 shadow-sm';
  @endphp
  @include('layouts.partials.hospital_compare')

  <!-- ข้อมูลบริการรายโรงพยาบาล -->
  <section id="hospital" class="pb-4">
    <div class="container-fluid">
      
      <!-- NAV PILLS -->
      <ul class="nav nav-pills overflow-auto flex-nowrap pb-1" id="hospPills" role="tablist">
        @foreach($hospitalData as $hospcode => $data)
        @php
          $shortName = preg_replace('/^(โรงพยาบาลสมเด็จพระยุพราช|โรงพยาบาล)/u', 'รพ.', $data['hospname']);
        @endphp
        <li class="nav-item me-2" role="presentation">
          <button class="nav-link hosp-tab {{ $loop->first ? 'active' : '' }}" style="{{ $hospVars($hospcode) }}" id="tab-{{ $hospcode }}" data-bs-toggle="pill" data-bs-target="#pane-{{ $hospcode }}" type="button" role="tab" aria-controls="pane-{{ $hospcode }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
            <i class="fa-solid fa-hospital me-1"></i> {{ $shortName }}
          </button>
        </li>
        @endforeach
      </ul>

      <!-- TAB PANES -->
      <div class="tab-content mt-3" id="hospPillsContent">

        @foreach($hospitalData as $hospcode => $data)
        @php
          $op_records = $data['operation'];
        @endphp
        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="pane-{{ $hospcode }}" role="tabpanel" aria-labelledby="tab-{{ $hospcode }}" tabindex="0">          
          <div class="glass p-4 rounded-4 shadow-sm border border-light" style="{{ $hospVars($hospcode) }}">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h6 class="fw-bold text-hosp mb-0"><i class="fa-solid fa-scissors text-hosp me-2"></i>[{{ $hospcode }}] ข้อมูลการผ่าตัด {{ $data['hospname'] }} ปีงบประมาณ {{ $budget_year }}</h6>
              <div class="d-flex align-items-center gap-2">
                <span class="text-secondary small bg-white px-3 py-1 rounded-pill border border-light">Update: {{ $data['update_at'] ?? '-' }}</span>
              </div>
            </div>

            <div class="row g-4">
              <!-- ซ้าย: ตาราง -->
              <div class="col-lg-6">
                <div class="d-flex justify-content-end mb-2">
                  <button class="btn btn-sm btn-success rounded-pill px-3 shadow-sm" id="btn-{{ $hospcode }}-op">
                    <i class="fa-solid fa-file-excel me-1"></i> Excel
                  </button>
                </div>
                <div class="table-responsive">
                  <table id="table{{ $hospcode }}_op" class="table custom-table my-2" width="100%">
                    <thead>
                      <tr>
                        <th class="th-grey" width="45%">เดือน</th>
                        <th class="th-hosp">จำนวนผ่าตัด</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($op_records as $row)
                        <tr>
                          <td class="text-start ps-4"><i class="fa-regular fa-calendar-check text-secondary me-2"></i>{{ $row->month }}</td>
                          <td class="text-end pe-4 fw-bold text-hosp">{{ number_format($row->visit_operation) }} <span class="text-muted fw-normal small ms-1">เคส</span></td>
                        </tr>
                      @endforeach
                      <tr class="tr-total-hosp">
                        <td class="text-start ps-4 fw-bold">รวมทั้งหมด</td>
                        <td class="text-end pe-4 text-hosp">{{ number_format($op_records->sum('visit_operation')) }} <span class="fw-normal small ms-1">เคส</span></td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- ขวา: กราฟ -->
              <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4 h-100" style="background: rgba(255, 255, 255, 0.7);">
                  <div class="card-body p-3">
                    <h6 class="fw-bold text-hosp text-center mb-3"><i class="fa-solid fa-chart-line me-2"></i>กราฟสรุปจำนวนการผ่าตัดรายเดือน</h6>
                    <div id="chart_{{ $hospcode }}_operation" style="min-height: 280px;"></div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
        @endforeach

      </div>
    </div>
  </section>
  </div>{{-- จบโซนรายงานย้อนหลัง --}}

@endsection

@push('scripts')
  <script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>
  
  {{-- DataTables + Buttons --}}
  <script src="{{ asset('assets/vendor/datatables/js/jquery.dataTables.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/datatables/js/dataTables.bootstrap5.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/datatables-buttons/js/dataTables.buttons.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/datatables-buttons/js/buttons.bootstrap5.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/jszip/jszip.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/datatables-buttons/js/buttons.html5.min.js') }}"></script>
  <script src="{{ asset('assets/vendor/datatables-buttons/js/buttons.print.min.js') }}"></script>

  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const opData = @json($hospitalData);
      const hospColors = @json(collect($hospColor)->map(fn($c) => $c[0]));

      // Loop each hospital and render ApexChart
      Object.entries(opData).forEach(([code, h]) => {
        const rows = h.operation || [];
        const color = hospColors[code] || '#8b5cf6';
        const months = rows.map(r => r.month);
        const dataVals = rows.map(r => parseInt(r.visit_operation || 0));

        const el = document.querySelector(`#chart_${code}_operation`);
        if (el) {
          const options = {
            series: [{ name: 'เคสผ่าตัด', data: dataVals }],
            chart: {
              type: 'area',
              height: 280,
              sparkline: { enabled: false },
              toolbar: { show: false },
              fontFamily: 'inherit',
              animations: { enabled: true, easing: 'easeinout', speed: 500 }
            },
            colors: [color],
            fill: {
              type: 'gradient',
              gradient: {
                shadeIntensity: 1,
                opacityFrom: 0.45,
                opacityTo: 0.05,
                stops: [0, 95, 100]
              }
            },
            stroke: { curve: 'smooth', width: 2.5 },
            xaxis: {
              categories: months,
              labels: { style: { fontSize: '11px', colors: '#64748b' } },
              axisBorder: { show: false },
              axisTicks: { show: false }
            },
            yaxis: {
              labels: {
                formatter: val => Math.round(val),
                style: { fontSize: '11px', colors: '#64748b' }
              }
            },
            dataLabels: { enabled: false },
            legend: {
              position: 'top',
              horizontalAlign: 'right',
              fontSize: '11px',
              offsetY: -5
            },
            tooltip: {
              y: {
                formatter: val => (val || 0).toLocaleString('th-TH') + ' ครั้ง'
              }
            },
            grid: {
              borderColor: 'rgba(0,0,0,0.05)',
              strokeDashArray: 4
            }
          };
          const chart = new ApexCharts(el, options);
          chart.render();
        }

        // DataTables init for this hospital
        const tblId = `#table${code}_op`;
        if ($.fn.DataTable && $(tblId).length) {
          const dt = $(tblId).DataTable({
            paging: false,
            searching: false,
            info: false,
            responsive: true,
            ordering: false,
            buttons: [
              {
                extend: 'excelHtml5',
                text: 'Excel',
                title: `ข้อมูลการผ่าตัด Operation [${code}] ${h.hospname} ปีงบประมาณ {{ $budget_year }}`,
                className: 'd-none'
              }
            ]
          });
          $(`#btn-${code}-op`).on('click', () => {
            dt.button('.buttons-excel').trigger();
          });
        }
      });

      // Resize listener for hidden tabs
      $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function () {
        window.dispatchEvent(new Event('resize'));
      });
    });
  </script>
@endpush
