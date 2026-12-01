@extends('layouts.app')

@section('title', 'Dashboard | ' . config('app.app_abbr', 'YSOPOD'))

@push('styles')
<style>
  .card-hospital {
    border: none;
    backdrop-filter: blur(10px);
    transition: all 0.3s ease-in-out;
  }
  .text-purple {
    color: #8b5cf6 !important;
  }
  
  /* === Table Styling สวยๆ === */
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
  .th-blue { background: #e3f2fd !important; color: #0d47a1 !important; }
  .th-green { background: #e8f5e9 !important; color: #1b5e20 !important; }
  .th-orange { background: #fff3e0 !important; color: #e65100 !important; }
  .th-purple { background: #f3e5f5 !important; color: #4a148c !important; }
  .th-red { background: #ffebee !important; color: #b71c1c !important; }
  .th-grey { background: #f5f5f5 !important; color: #424242 !important; }
  .tr-total {
    background: #f1f8ff !important;
    font-weight: 800 !important;
    border-top: 2px solid #0d47a1 !important;
  }
  .text-orange { color: #e65100 !important; }
  
  /* === Premium Chart Cards (Minimal style) === */
  .card.card-chart-blue {
    border-top: 4px solid #2563eb !important;
  }
  .card.card-chart-blue .card-header {
    background: transparent !important;
    border-bottom: none !important;
    color: #2563eb !important;
    padding-top: 15px !important;
    padding-bottom: 2px !important;
  }
  .card.card-chart-orange {
    border-top: 4px solid #d97706 !important;
  }
  .card.card-chart-orange .card-header {
    background: transparent !important;
    border-bottom: none !important;
    color: #d97706 !important;
    padding-top: 15px !important;
    padding-bottom: 2px !important;
  }
  .card.card-chart-green {
    border-top: 4px solid #10b981 !important;
  }
  .card.card-chart-green .card-header {
    background: transparent !important;
    border-bottom: none !important;
    color: #10b981 !important;
    padding-top: 15px !important;
    padding-bottom: 2px !important;
  }
  .card.card-chart-red {
    border-top: 4px solid #ef4444 !important;
  }
  .card.card-chart-red .card-header {
    background: transparent !important;
    border-bottom: none !important;
    color: #ef4444 !important;
    padding-top: 15px !important;
    padding-bottom: 2px !important;
  }

  /* Base Glass Card */
  .card-hover {
    transition: all 0.3s ease-in-out;
  }
  .card-hover:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15) !important;
  }

  .card-theme-admit {
    background: #ffffff !important;
    border: 1px solid var(--glass-bd) !important;
    border-left: 6px solid #475569 !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05) !important;
  }
</style>
@endpush

@section('content')
@php
  $yearName = $budget_year_select->firstWhere('LEAVE_YEAR_ID', $budget_year)->LEAVE_YEAR_NAME ?? $budget_year;
@endphp

  <!-- HERO -->
  <header class="py-4">
    <div class="container-fluid">      
        <div class="row g-4 align-items-center">
          <div class="col-lg-7">          
            <div class="d-flex align-items-center gap-3">
              <div class="bg-danger bg-opacity-10 rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; border: 1px solid rgba(244, 63, 94, 0.2);">
                <i class="fa-solid fa-bed-pulse fs-4 text-danger"></i>
              </div>
              <div>
                <h4 class="fw-bold mb-1" style="color: #1e293b;">ข้อมูลบริการผู้ป่วยใน (IPD)</h4>
                <p class="text-secondary small mb-0"><i class="fa-solid fa-square-poll-vertical text-green me-1"></i>{{ config('app.system_title', 'Yasothon One Province One Data') }}</p>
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
    $fmtMoney = fn($n) => number_format((float)($n ?? 0), 2);

    $hospColors = [
      '10701' => ['border' => '#8b5cf6', 'bg_light' => '#f5f3ff', 'text' => '#7c3aed', 'icon_bg' => 'rgba(139, 92, 246, 0.12)'],
      '10963' => ['border' => '#06b6d4', 'bg_light' => '#ecfeff', 'text' => '#0891b2', 'icon_bg' => 'rgba(6, 182, 212, 0.12)'],
      '10964' => ['border' => '#ec4899', 'bg_light' => '#fdf2f8', 'text' => '#db2777', 'icon_bg' => 'rgba(236, 72, 153, 0.12)'],
      '10965' => ['border' => '#f59e0b', 'bg_light' => '#fef3c7', 'text' => '#d97706', 'icon_bg' => 'rgba(245, 158, 11, 0.12)'],
      '10966' => ['border' => '#3b82f6', 'bg_light' => '#eff6ff', 'text' => '#2563eb', 'icon_bg' => 'rgba(59, 130, 246, 0.12)'],
      '10967' => ['border' => '#10b981', 'bg_light' => '#ecfdf5', 'text' => '#059669', 'icon_bg' => 'rgba(16, 185, 129, 0.12)'],
      '10968' => ['border' => '#6366f1', 'bg_light' => '#eef2ff', 'text' => '#4f46e5', 'icon_bg' => 'rgba(99, 102, 241, 0.12)'],
      '10969' => ['border' => '#14b8a6', 'bg_light' => '#f0fdfa', 'text' => '#0d9488', 'icon_bg' => 'rgba(20, 184, 166, 0.12)'],
      '11444' => ['border' => '#f43f5e', 'bg_light' => '#fff1f2', 'text' => '#e11d48', 'icon_bg' => 'rgba(244, 63, 94, 0.12)'],
      // Fallback for Amnat Charoen codes if used
      '10985' => ['border' => '#8b5cf6', 'bg_light' => '#f5f3ff', 'text' => '#7c3aed', 'icon_bg' => 'rgba(139, 92, 246, 0.12)'],
      '10986' => ['border' => '#06b6d4', 'bg_light' => '#ecfeff', 'text' => '#0891b2', 'icon_bg' => 'rgba(6, 182, 212, 0.12)'],
      '10987' => ['border' => '#ec4899', 'bg_light' => '#fdf2f8', 'text' => '#db2777', 'icon_bg' => 'rgba(236, 72, 153, 0.12)'],
      '10988' => ['border' => '#f59e0b', 'bg_light' => '#fef3c7', 'text' => '#d97706', 'icon_bg' => 'rgba(245, 158, 11, 0.12)'],
      '10989' => ['border' => '#3b82f6', 'bg_light' => '#eff6ff', 'text' => '#2563eb', 'icon_bg' => 'rgba(59, 130, 246, 0.12)'],
      '10990' => ['border' => '#10b981', 'bg_light' => '#ecfdf5', 'text' => '#059669', 'icon_bg' => 'rgba(16, 185, 129, 0.12)'],
      '10703' => ['border' => '#f43f5e', 'bg_light' => '#fff1f2', 'text' => '#e11d48', 'icon_bg' => 'rgba(244, 63, 94, 0.12)'],
    ];
    $paletteList = array_values($hospColors);
  @endphp

  {{-- แบ่งหน้าเป็นสองโซน: ข้อมูล ณ ปัจจุบัน และรายงานย้อนหลัง --}}
  <style>
    .zone { margin: 0 .5rem 1.75rem; border-radius: 22px; padding-bottom: .75rem; border: 1px solid transparent; }
    .zone-now { background: rgba(209, 250, 229, .45); border-color: rgba(16, 185, 129, .25); }
    .zone-history { background: rgba(219, 234, 254, .5); border-color: rgba(59, 130, 246, .25); scroll-margin-top: 90px; }
    .zone-head { border-radius: 21px 21px 0 0; padding: .7rem 1rem; margin-bottom: 1rem; }
    .zone-now .zone-head { background: #d1fae5; color: #065f46; }
    .zone-history .zone-head { background: #dbeafe; color: #1e40af; }

    /* แถบตัวกรองของรายงานย้อนหลัง */
    .zone-filter { display: flex; flex-wrap: wrap; align-items: center; background: #fff; border-radius: 999px; padding: .25rem; box-shadow: 0 4px 14px rgba(30, 64, 175, .12); }
    .zone-filter label { display: flex; align-items: center; gap: .4rem; margin: 0; padding-left: .85rem; color: #3b82f6; }
    .zone-filter label + label { border-left: 1px solid #dbeafe; margin-left: .25rem; }
    .zone-filter .form-select { border: 0; background-color: transparent; font-weight: 600; color: #1e293b; width: auto; padding-left: .25rem; cursor: pointer; }
    .zone-filter .form-select:focus { box-shadow: 0 0 0 2px #93c5fd; border-radius: 999px; }
    .zone-filter .btn { border-radius: 999px; padding: .4rem 1.1rem; margin-left: .35rem; font-weight: 600; }

    .bed-row { display: grid; grid-template-columns: minmax(0, 1fr) 3rem 3rem 3rem 4.2rem; column-gap: .25rem; align-items: center; }
    .bed-row > div:not(:first-child) { white-space: nowrap; }

    /* มือถือ */
    @media (max-width: 575.98px) {
      .zone { margin-left: 0; margin-right: 0; }
      .zone-filter { width: 100%; border-radius: 16px; padding: .4rem; }
      .zone-filter label { flex: 1 1 100%; padding: .15rem .5rem; }
      .zone-filter label + label { border-left: 0; border-top: 1px solid #dbeafe; margin-left: 0; }
      .zone-filter .form-select { flex: 1; }
      .zone-filter .btn { flex: 1 1 100%; margin: .35rem 0 0; }
      #AdmiitDetailModal .modal-body { padding: .6rem; }
      #AdmiitDetailModal .bed-table th, #AdmiitDetailModal .bed-table td { padding: .4rem .3rem !important; font-size: .85rem; }
      #AdmiitDetailModal .bed-table th:last-child { width: auto !important; text-align: right; }
      #AdmiitDetailModal .bed-table td small, #AdmiitDetailModal .bed-bar { display: none; }
      #AdmiitDetailModal .bed-table td .d-flex { justify-content: flex-end; }
      #AdmiitDetailModal .bed-table td .d-flex span { min-width: 0 !important; }
      #AdmiitDetailModal .bed-table td:first-child { font-size: .8rem; }
      #AdmiitDetailModal .bed-stat .num { font-size: 1.35rem; }
    }
  </style>
  <div class="zone zone-now">
    <div class="zone-head d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-signal me-2"></i>สถานการณ์ปัจจุบัน</h5>
      <span class="small fw-semibold">
        {{ ($latestBed = $ipd_bed_dep->max('updated_at'))
            ? 'ข้อมูลเตียงล่าสุด ' . \Carbon\Carbon::parse($latestBed)->locale('th')->isoFormat('D MMM YYYY เวลา H:mm') . ' น.'
            : 'ยังไม่มีข้อมูลเตียง' }}
      </span>
    </div>
  <!-- ข้อมูลเตียง ---------------------------------------------------------------------------------------- -->
  <section id="bed" class="pb-2">
    <div class="container-fluid">
      <div class="row g-3">

        <!-- กำลังรักษาอยู่ (แดงพาสเทล) --------------------------------------------------------------------------------------------->
        <div class="col-12 col-md-6 col-xl-3">
          <a href="#" data-bs-toggle="modal" data-bs-target="#AdmiitDetailModal"
            class="text-decoration-none text-dark">

            <div class="card card-theme-admit card-hover glass p-3 h-100">

              <!-- ส่วนหัว -->
              <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="mb-0 fw-bold" style="color: #475569;">กำลังรักษาอยู่</h6>

                <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 45px; height: 45px; background-color: rgba(71, 85, 105, 0.1);">
                  <i class="fa-solid fa-hospital-user fs-4" style="color: #475569;"></i>
                </div>
              </div>

              <!-- ตัวเลข -->
              <div class="d-flex justify-content-between text-center">

                <div class="flex-fill px-1">
                  <div class="small text-secondary">จำนวนเตียง</div>
                  <div class="fw-bold text-primary" style="font-size:1.9rem;">
                    {{ $fmtInt($total_bed_qty ?? 0) }}
                  </div>
                  <i class="fa-solid fa-bed text-primary"></i>
                </div>

                <div class="vr mx-2 d-none d-sm-block"></div>

                <div class="flex-fill px-1">
                  <div class="small text-secondary">Admit</div>
                  <div class="fw-bold text-danger" style="font-size:1.9rem;">
                    {{ $fmtInt($total_bed_use ?? 0) }}
                  </div>
                  <i class="fa-solid fa-bed-pulse text-danger"></i>
                </div>

                <div class="vr mx-2 d-none d-sm-block"></div>

                <div class="flex-fill px-1">
                  <div class="small text-secondary">เตียงว่าง</div>
                  <div class="fw-bold text-success" style="font-size:1.9rem;">
                    {{ $fmtInt($total_bed_empty ?? 0) }}
                  </div>
                  <i class="fa-solid fa-bed text-success"></i>
                </div>

              </div>
            </div>
          </a>
        </div>

        {{-- Modal ข้อมูลเตียง: สรุปจังหวัด + ราย รพ. คลิกแถวเพื่อดูรายแผนก --}}
        <style>
          #AdmiitDetailModal .modal-content { border: 0; border-radius: 20px; overflow: hidden; background: #f8fafc; }
          #AdmiitDetailModal .bed-stat { background: #fff; border-radius: 14px; padding: .75rem; text-align: center; box-shadow: 0 2px 10px rgba(15, 23, 42, .06); }
          #AdmiitDetailModal .bed-stat .num { font-size: 1.7rem; font-weight: 700; line-height: 1.2; }
          #AdmiitDetailModal .bed-table { border-collapse: separate; border-spacing: 0 .35rem; margin: 0; }
          #AdmiitDetailModal .bed-table th { font-size: .85rem; color: #64748b; font-weight: 600; border: 0; background: transparent; white-space: nowrap; }
          #AdmiitDetailModal .bed-table tbody td, #AdmiitDetailModal .bed-table tfoot td { background: #fff; border: 0; padding: .55rem .75rem; }
          #AdmiitDetailModal .bed-table tfoot td { background: #e0ecff; font-weight: 700; }
          #AdmiitDetailModal .bed-table tr > td:first-child { border-radius: 12px 0 0 12px; }
          #AdmiitDetailModal .bed-table tr > td:last-child { border-radius: 0 12px 12px 0; }
          #AdmiitDetailModal tr.hosp-detail-link { cursor: pointer; }
          #AdmiitDetailModal tr.hosp-detail-link:hover td { background: #eff6ff; }
          #AdmiitDetailModal .bed-bar { height: 7px; border-radius: 99px; background: #e2e8f0; overflow: hidden; }
          #AdmiitDetailModal .bed-bar > span { display: block; height: 100%; border-radius: 99px; }
        </style>
        @php
          // สีตามอัตราใช้เตียง: ต่ำกว่า 60 เขียว, 60-79 ส้ม, 80 ขึ้นไปแดง (ตรงกับใน JavaScript ด้านล่าง)
          $bedColor = fn($rate) => $rate >= 80 ? '#e11d48' : ($rate >= 60 ? '#d97706' : '#059669');
          $sum_bed_qty = $ipd_bed_dep->sum('bed_qty');
          $sum_bed_use = $ipd_bed_dep->sum('bed_use');
          $total_occupancy = $sum_bed_qty > 0 ? ($sum_bed_use / $sum_bed_qty) * 100 : 0;
        @endphp
        <div class="modal fade" id="AdmiitDetailModal" tabindex="-1" aria-labelledby="hospitalDetailLabel" aria-hidden="true">
          <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content shadow-lg">
              <div class="modal-header text-white border-0" style="background: linear-gradient(135deg, #2f6fb6, #4b8edc);">
                <h5 class="modal-title fw-bold" id="hospitalDetailLabel">
                  <i class="fa-solid fa-bed-pulse me-2"></i>ข้อมูลเตียงขณะนี้
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>

              <div class="modal-body">
                {{-- หน้ารวมโรงพยาบาล --}}
                <div id="hospital-list">
                  <div class="row g-2 mb-2">
                    @foreach ([['จำนวนเตียง', number_format($sum_bed_qty), '#2563eb'], ['Admit', number_format($sum_bed_use), '#e11d48'], ['เตียงว่าง', number_format($sum_bed_qty - $sum_bed_use), '#059669'], ['อัตราใช้เตียง', number_format($total_occupancy, 2) . '%', $bedColor($total_occupancy)]] as [$label, $value, $color])
                      <div class="col-6 col-md-3">
                        <div class="bed-stat">
                          <div class="small text-secondary">{{ $label }}</div>
                          <div class="num" style="color: {{ $color }};">{{ $value }}</div>
                        </div>
                      </div>
                    @endforeach
                  </div>
                  <div class="table-responsive">
                    <table class="table align-middle bed-table">
                      <thead>
                        <tr>
                          <th>โรงพยาบาล</th>
                          <th class="text-end">เตียง</th>
                          <th class="text-end">Admit</th>
                          <th class="text-end">ว่าง</th>
                          <th style="width: 32%;">อัตราใช้เตียง</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($ipd_bed_dep as $h)
                          @php $rate = $h->bed_qty > 0 ? ($h->bed_use / $h->bed_qty) * 100 : 0; @endphp
                          <tr class="hosp-detail-link" tabindex="0" data-hospcode="{{ $h->hospcode }}" data-hospname="{{ $h->hospname }}">
                            <td>
                              <div class="fw-semibold text-dark">{{ $h->hospname }}</div>
                              <small class="text-muted">{{ $h->hospcode }} · {{ \Carbon\Carbon::parse($h->updated_at)->locale('th')->isoFormat('D MMM YYYY H:mm') }} น.</small>
                            </td>
                            <td class="text-end">{{ number_format($h->bed_qty) }}</td>
                            <td class="text-end text-danger fw-semibold">{{ number_format($h->bed_use) }}</td>
                            <td class="text-end text-success fw-semibold">{{ number_format($h->bed_qty - $h->bed_use) }}</td>
                            <td>
                              <div class="d-flex align-items-center gap-2">
                                <div class="bed-bar flex-grow-1"><span style="width: {{ min($rate, 100) }}%; background: {{ $bedColor($rate) }};"></span></div>
                                <span class="fw-bold text-end" style="min-width: 4.6rem; color: {{ $bedColor($rate) }};">{{ number_format($rate, 2) }}%</span>
                              </div>
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                  <div class="small text-secondary mt-1">คลิกที่ รพ. เพื่อดูรายแผนก · สีเขียวต่ำกว่า 60% ส้ม 60–79% แดงตั้งแต่ 80%</div>
                </div>

                {{-- หน้ารายละเอียดเตียง (ซ่อนเริ่มต้น) --}}
                <div id="bed-detail" style="display: none;">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 id="modal-hospname" class="fw-bold text-primary mb-0"></h6>
                    <button type="button" id="btn-back" class="btn btn-outline-primary btn-sm rounded-pill">
                      <i class="bi bi-arrow-left"></i> กลับ
                    </button>
                  </div>
                  <div class="table-responsive">
                    <table class="table align-middle bed-table" id="bedDetailTable">
                      <thead>
                        <tr>
                          <th>แผนก</th>
                          <th class="text-end">เตียง</th>
                          <th class="text-end">Admit</th>
                          <th class="text-end">ว่าง</th>
                          <th style="width: 32%;">อัตราใช้เตียง</th>
                        </tr>
                      </thead>
                      <tbody>
                        <tr><td colspan="5" class="text-muted">เลือกโรงพยาบาลเพื่อดูรายละเอียด...</td></tr>
                      </tbody>
                      <tfoot>
                        <tr>
                          <td>รวม</td>
                          <td class="text-end" id="sum-bed"></td>
                          <td class="text-end text-danger" id="sum-use"></td>
                          <td class="text-end text-success" id="sum-empty"></td>
                          <td class="text-end text-primary" id="sum-rate"></td>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Block แยกแต่ละ รพ (การ์ดขาวขอบสี ดูสะอาดเหมือน AOPOD) ----------------------------------------------------->
        @foreach($bedData as $hospcode => $data)
        @php
          $c = $hospColors[$hospcode] ?? $paletteList[$loop->index % count($paletteList)];
        @endphp
        <div class="col-12 col-md-6 col-xl-3">
            <div class="card card-hover glass p-3 h-100" style="background: #ffffff !important; border: 1px solid var(--glass-bd) !important; border-left: 6px solid {{ $c['border'] }} !important; box-shadow: 0 4px 15px rgba(0,0,0,0.05) !important;">

                <!-- หัวข้อ Card -->
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div>
                        <h6 class="mb-1 fw-bold" style="color: {{ $c['text'] }};">
                            ข้อมูลเตียง{{ $data['hospname'] }}
                        </h6>
                        @if(!empty($data['updated_at']))
                            <small class="text-muted d-block" style="font-size: 0.73rem;">
                                <i class="fa-regular fa-clock me-1 text-secondary"></i>อัปเดต {{ \Carbon\Carbon::parse($data['updated_at'])->locale('th')->isoFormat('D MMM YYYY H:mm') }} น.
                            </small>
                        @else
                            <small class="text-muted d-block" style="font-size: 0.73rem;">
                                <i class="fa-regular fa-clock me-1 text-secondary"></i>ยังไม่มีข้อมูล
                            </small>
                        @endif
                    </div>
                    <div class="rounded-circle p-2 d-flex align-items-center justify-content-center flex-shrink-0 ms-2" style="width: 35px; height: 35px; background: {{ $c['icon_bg'] }};">
                      <i class="fa-solid fa-bed-pulse fs-5" style="color: {{ $c['border'] }} !important;"></i>
                    </div>
                </div>
                <!-- Header -->
                <div class="bed-row mb-1">
                    <div class="small text-secondary">แผนก</div>
                    <div class="small text-secondary text-center">เตียง</div>
                    <div class="small text-secondary text-center">Admit</div>
                    <div class="small text-secondary text-center">ว่าง</div>
                    <div class="small text-secondary text-center">ใช้ (%)</div>
                </div>
                <hr class="my-2" style="border-top: 1px solid rgba(0,0,0,0.15); opacity: 1; margin: 6px 0;">
                <!-- รายการเตียงแต่ละแผนก -->
                @foreach($data['beds'] as $b)
                    @php 
                        $empty = $b->bed_qty - $b->bed_use;
                    @endphp
                    <div class="bed-row mb-1 small">
                        <div class="fw-bold">
                            {{ $b->bed_name }}
                        </div>
                        <div class="text-center fw-bold">
                            {{ $b->bed_qty }}
                        </div>
                        <div class="text-center fw-bold text-danger">
                            {{ $b->bed_use }}
                        </div>
                        <div class="text-center fw-bold text-success">
                            {{ $empty }}
                        </div>
                        <!-- อัตราครองเตียงพร้อมสี (เขียว / ส้ม / แดง) -->
                        <div class="text-center fw-bold"
                            @if($b->bed_rate >= 80)
                                style="color:#f43f5e;"      {{-- แดง (สูง) --}}
                            @elseif($b->bed_rate >= 60)
                                style="color:#f59e0b;"      {{-- ส้ม (ปานกลาง) --}}
                            @else
                                style="color:#10b981;"      {{-- เขียว (ปกติ) --}}
                            @endif
                        >
                            {{ $b->bed_rate }}%
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endforeach        
      </div>
    </div>
  </section>

  </div>{{-- จบโซนปัจจุบัน --}}

  <div class="zone zone-history" id="summary">
    {{-- เลือกปีงบประมาณ ----------------------------------------------------------------------------------------------------------}}
    <form method="POST" action="{{ route('web.index') }}#summary" class="zone-head d-flex flex-wrap justify-content-between align-items-center gap-2">
      @csrf
      <h5 class="fw-bold mb-0"><i class="fa-solid fa-chart-column me-2"></i>รายงานย้อนหลัง</h5>
      <div class="zone-filter">
                <label><i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                <select class="form-select" name="budget_year" aria-label="ปีงบประมาณ">
                  @foreach ($budget_year_select as $row)
                    <option value="{{ $row->LEAVE_YEAR_ID }}"
                      {{ (int)$budget_year === (int)$row->LEAVE_YEAR_ID ? 'selected' : '' }}>
                      {{ $row->LEAVE_YEAR_NAME }}
                    </option>
                  @endforeach
                </select>
                </label>
                <label><i class="fa-regular fa-calendar" aria-hidden="true"></i>
                <select class="form-select" name="month" aria-label="เดือนของตารางเทียบ">
                  <option value="">ทั้งปี</option>
                  @foreach ([10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม', 1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน'] as $num => $name)
                    <option value="{{ $num }}" @selected($month === $num)>{{ $name }}</option>
                  @endforeach
                </select>
                </label>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-1"></i>{{ __('ค้นหา') }}</button>
      </div>
    </form>

  @include('dashboard_ipd_compare')

  {{-- ข้อมูลบริการ----------------------------------------------------------------------------------------------------------}}
  <section id="hospital" class="pb-2">
    <div class="container-fluid">
    
      <!-- NAV PILLS (ปุ่มโรงพยาบาลสไตล์โมเดิร์นพร้อมไอคอน) -->
      <ul class="nav nav-pills overflow-auto flex-nowrap pb-1" id="hospPills" role="tablist">
        @foreach($hospitalData as $hospcode => $data)
        @php
          $shortName = preg_replace('/^(โรงพยาบาลสมเด็จพระยุพราช|โรงพยาบาล)/u', 'รพ.', $data['hospname']);
        @endphp
        <li class="nav-item me-2" role="presentation">
          <button class="nav-link {{ $loop->first ? 'active' : '' }}" id="tab-{{ $hospcode }}" data-bs-toggle="pill" data-bs-target="#pane-{{ $hospcode }}" type="button" role="tab" aria-controls="pane-{{ $hospcode }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
            <i class="fa-solid fa-hospital me-1"></i> {{ $shortName }}
          </button>
        </li>
        @endforeach
      </ul>

      <!-- TAB PANES -->
      <div class="tab-content mt-3" id="hospPillsContent">

        @foreach($hospitalData as $hospcode => $data)
        @php
          $ipd_records = $data['ipd'];
          $config = DB::table('hospital_config')->where('hospcode', $hospcode)->first();
          $bed_report = $config->bed_report ?? 30;
        @endphp
        <div class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" id="pane-{{ $hospcode }}" role="tabpanel" aria-labelledby="tab-{{ $hospcode }}" tabindex="0">          
          <!-- IPD -->
          <div class="glass p-3" style="background: rgba(255,255,255,0.85) !important;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold"><i class="fa-solid fa-hospital-user text-primary me-2"></i>[{{ $hospcode }}] ข้อมูลบริการผู้ป่วยใน IPD {{ $data['hospname'] }} {{ $yearName }}</h6>
              <div class="d-flex align-items-center gap-2">
                <span class="text-secondary small">Update {{ $data['update_at'] ?? '-' }}</span>
              </div>
            </div>

            <!-- 4 ApexCharts Minimal Style Cards -->
            <div class="row mt-3">
              <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden card-chart-blue">
                  <div class="card-header py-2">
                    <h6 class="text-center fw-bold mb-0">📈 จำนวน AN</h6>
                  </div>
                  <div class="card-body">
                    <div id="an_chart_{{ $hospcode }}"></div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden card-chart-green">
                  <div class="card-header py-2">
                    <h6 class="text-center fw-bold mb-0">📈 อัตราครองเตียง (%)</h6>
                  </div>
                  <div class="card-body">
                    <div id="bed_occupancy_{{ $hospcode }}"></div>
                  </div>
                </div>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden card-chart-orange">
                  <div class="card-header py-2">
                    <h6 class="text-center fw-bold mb-0">📊 AdjRW</h6>
                  </div>
                  <div class="card-body">
                    <div id="adjrw_chart_{{ $hospcode }}"></div>
                  </div>
                </div>
              </div>
              <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden card-chart-red">
                  <div class="card-header py-2">
                    <h6 class="text-center fw-bold mb-0">📊 CMI</h6>
                  </div>
                  <div class="card-body">
                    <div id="cmi_chart_{{ $hospcode }}"></div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Export Buttons & Table -->
            <div class="d-flex justify-content-end mb-2">
              <div id="btn-{{ $hospcode }}-ipd"></div>
            </div>
            <div class="table-responsive">
              <table id="table{{ $hospcode }}_ipd" class="table custom-table my-3" width="100%">
                <thead>
                  <tr>
                    <th class="th-grey" rowspan="2" width="4%">เดือน</th>
                    <th class="th-blue" rowspan="2">จำนวน AN</th>
                    <th class="th-blue" rowspan="2">วันนอนรวม</th> 
                    <th class="th-green" rowspan="2">อัตราครองเตียง (%)</th>
                    <th class="th-green" rowspan="2">Active Base (เตียง)</th>       
                    <th class="th-orange" rowspan="2">AdjRW</th>  
                    <th class="th-orange" rowspan="2">CMI</th>
                    <th class="th-purple" colspan="3">ค่ารักษาพยาบาล</th>                
                  </tr>    
                  <tr> 
                    <th class="th-purple">ค่ารักษารวม</th>
                    <th class="th-purple">ค่า Lab</th>
                    <th class="th-purple">ค่า ยา</th>                 
                  </tr>    
                </thead>
                <tbody>
                  @php 
                    $sum_an_total = 0; 
                    $sum_admdate = 0;   
                    $sum_adjrw = 0; 
                    $sum_inc_total = 0;  
                    $sum_inc_lab_total = 0;
                    $sum_inc_drug_total = 0;
                  @endphp
                  @foreach($ipd_records as $row) 
                  <tr>
                    <td align="center">{{ $row->month }}</td>
                    <td align="right">{{ number_format($row->an_total) }}</td>
                    <td align="right">{{ number_format($row->admdate) }}</td>
                    <td align="right" class="fw-bold text-success">{{ number_format($row->bed_occupancy, 2) }}%</td>
                    <td align="right">{{ number_format($row->active_bed, 2) }}</td>
                    <td align="right">{{ number_format($row->adjrw, 4) }}</td>
                    <td align="right" class="text-primary">{{ number_format($row->cmi, 2) }}</td>
                    <td align="right">{{ number_format($row->inc_total, 2) }}</td>
                    <td align="right">{{ number_format($row->inc_lab_total, 2) }}</td>
                    <td align="right">{{ number_format($row->inc_drug_total, 2) }}</td>
                  </tr>
                  @php 
                    $sum_an_total += $row->an_total; 
                    $sum_admdate += $row->admdate; 
                    $sum_adjrw += $row->adjrw;
                    $sum_inc_total += $row->inc_total; 
                    $sum_inc_lab_total += $row->inc_lab_total; 
                    $sum_inc_drug_total += $row->inc_drug_total;
                  @endphp
                  @endforeach 
                  @php                   
                    $sum_bed_occupancy = ($sum_admdate > 0 && $bed_report > 0 && $diff_days > 0) ? round(($sum_admdate * 100) / ($bed_report * $diff_days), 2) : 0;  
                    $sum_active_bed = ($sum_admdate > 0 && $diff_days > 0) ? round($sum_admdate / $diff_days, 2) : 0;
                    $sum_cmi = ($sum_an_total > 0) ? round($sum_adjrw / $sum_an_total, 2) : 0; 
                  @endphp   
                  <tr class="tr-total">
                    <td align="center">รวม</td>
                    <td align="right">{{ number_format($sum_an_total) }}</td>
                    <td align="right">{{ number_format($sum_admdate) }}</td>
                    <td align="right">{{ number_format($sum_bed_occupancy, 2) }}%</td>     
                    <td align="right">{{ number_format($sum_active_bed, 2) }}</td>   
                    <td align="right">{{ number_format($sum_adjrw, 4) }}</td>  
                    <td align="right" class="text-primary">{{ number_format($sum_cmi, 2) }}</td> 
                    <td align="right">{{ number_format($sum_inc_total, 2) }}</td>
                    <td align="right">{{ number_format($sum_inc_lab_total, 2) }}</td>
                    <td align="right">{{ number_format($sum_inc_drug_total, 2) }}</td>
                  </tr>   
                </tbody>
              </table>
            </div>
          </div>
          <br>
        </div>
        @endforeach

      </div>
    </div>
  </section>
  </div>{{-- จบโซนรายงานย้อนหลัง --}}

@endsection

@push('scripts')
  {{-- ApexCharts Library --}}
  <script src="{{ asset('assets/vendor/apexcharts/apexcharts.min.js') }}"></script>

  {{-- Interactive Script for Bed Detail Modal --}}
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const hospitalList = document.getElementById('hospital-list');
      const bedDetail = document.getElementById('bed-detail');
      const btnBack = document.getElementById('btn-back');
      const tbody = document.querySelector('#bedDetailTable tbody');
      const sumBed = document.getElementById('sum-bed');
      const sumUse = document.getElementById('sum-use');
      const sumEmpty = document.getElementById('sum-empty');
      const sumRate = document.getElementById('sum-rate');
      const hospNameEl = document.getElementById('modal-hospname');

      // คลิกชื่อโรงพยาบาลเพื่อดูรายละเอียดเตียง
      document.addEventListener('click', function (e) {
        const link = e.target.closest('.hosp-detail-link');
        if (!link) return;

        e.preventDefault();
        const hospcode = link.dataset.hospcode;
        const hospname = link.dataset.hospname;

        hospNameEl.innerText = hospname;
        tbody.innerHTML = `<tr><td colspan="5" class="text-muted">กำลังโหลดข้อมูล...</td></tr>`;

        fetch(`{{ url('web/bed_dep') }}/${hospcode}`)
          .then(res => {
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return res.json();
          })
          .then(data => {
            tbody.innerHTML = '';

            if (data.beds && data.beds.length > 0) {
              data.beds.forEach(b => {
                const empty = b.bed_qty - b.bed_use;
                      const rate = Number(b.bed_rate) || 0;
                      const color = rate >= 80 ? '#e11d48' : (rate >= 60 ? '#d97706' : '#059669');

                      tbody.innerHTML += `
                        <tr>
                          <td><div class="fw-semibold">${b.bed_name ?? '-'}</div><small class="text-muted">${b.bed_code}</small></td>
                          <td class="text-end">${b.bed_qty}</td>
                          <td class="text-end text-danger fw-semibold">${b.bed_use}</td>
                          <td class="text-end text-success fw-semibold">${empty}</td>
                          <td>
                            <div class="d-flex align-items-center gap-2">
                              <div class="bed-bar flex-grow-1"><span style="width: ${Math.min(rate, 100)}%; background: ${color};"></span></div>
                              <span class="fw-bold text-end" style="min-width: 4.6rem; color: ${color};">${rate.toFixed(2)}%</span>
                            </div>
                          </td>
                        </tr>`;
              });
            } else {
              tbody.innerHTML = `<tr><td colspan="5" class="text-muted">ไม่พบข้อมูลเตียง</td></tr>`;
            }

            sumBed.innerText = (data.summary?.total || 0).toLocaleString();
            sumUse.innerText = (data.summary?.used || 0).toLocaleString();
            sumEmpty.innerText = (data.summary?.empty || 0).toLocaleString();
            sumRate.innerText = `${data.summary?.rate || 0}%`;

            hospitalList.style.display = 'none';
            bedDetail.style.display = 'block';
          })
          .catch(err => {
            console.error("❌ Fetch error:", err);
            tbody.innerHTML = `<tr><td colspan="5" class="text-danger">โหลดข้อมูลไม่สำเร็จ</td></tr>`;
          });
      });

      // เลือกแถวด้วยคีย์บอร์ด และเปิดใหม่ทุกครั้งให้เริ่มที่หน้ารวม
      hospitalList.addEventListener('keydown', e => {
        if ((e.key === 'Enter' || e.key === ' ') && e.target.classList.contains('hosp-detail-link')) {
          e.preventDefault();
          e.target.click();
        }
      });
      document.getElementById('AdmiitDetailModal').addEventListener('hidden.bs.modal', () => btnBack.click());

      // ปุ่มกลับ
      if (btnBack) {
        btnBack.addEventListener('click', () => {
          bedDetail.style.display = 'none';
          hospitalList.style.display = 'block';
        });
      }
    });
  </script>

  {{-- Dynamic ApexCharts & DataTables Rendering for all Hospitals --}}
  <script>
    document.addEventListener("DOMContentLoaded", () => {
      const hospitalsData = {
        @foreach($hospitalData as $hospcode => $data)
        "{{ $hospcode }}": {
          hospname: @json($data['hospname']),
          months: @json(collect($data['ipd'])->pluck('month')),
          an_total: @json(collect($data['ipd'])->pluck('an_total')),
          adjrw: @json(collect($data['ipd'])->pluck('adjrw')),
          bed_occupancy: @json(collect($data['ipd'])->pluck('bed_occupancy')),
          cmi: @json(collect($data['ipd'])->pluck('cmi'))
        },
        @endforeach
      };

      const commonAreaChartOptions = (seriesName, categories, data, color, unit, formatFn) => ({
        series: [{ name: seriesName, data: data }],
        chart: {
          height: 250,
          type: 'area',
          toolbar: { show: false },
          animations: { enabled: true, easing: 'easeinout', speed: 800 }
        },
        colors: [color],
        markers: { size: 4 },
        fill: {
          type: "gradient",
          gradient: { shadeIntensity: 1, opacityFrom: 0.3, opacityTo: 0.4, stops: [0, 90, 100] }
        },
        stroke: { curve: 'smooth', width: 2 },
        dataLabels: {
          enabled: true,
          formatter: formatFn,
          style: { fontSize: '11px', colors: [color] },
          background: { enabled: true, foreColor: '#fff', borderRadius: 2 }
        },
        xaxis: {
          categories: categories,
          labels: { style: { fontSize: '13px' } }
        },
        yaxis: {
          title: { text: unit },
          labels: { formatter: val => val ? Math.round(val).toLocaleString('th-TH') : 0 }
        }
      });

      Object.entries(hospitalsData).forEach(([code, h]) => {
        // 1. Chart AN
        const anEl = document.querySelector("#an_chart_" + code);
        if (anEl) {
          new ApexCharts(anEl, commonAreaChartOptions('จำนวน AN', h.months, h.an_total, '#2563eb', 'ราย', val => val ? Math.round(val).toLocaleString('th-TH') : '')).render();
        }

        // 2. Chart Bed Occupancy
        const bedEl = document.querySelector("#bed_occupancy_" + code);
        if (bedEl) {
          new ApexCharts(bedEl, commonAreaChartOptions('อัตราครองเตียง (%)', h.months, h.bed_occupancy, '#10b981', 'ร้อยละ (%)', val => val ? parseFloat(val).toFixed(1) + '%' : '')).render();
        }

        // 3. Chart AdjRW
        const adjrwEl = document.querySelector("#adjrw_chart_" + code);
        if (adjrwEl) {
          new ApexCharts(adjrwEl, commonAreaChartOptions('AdjRW', h.months, h.adjrw, '#d97706', 'AdjRW', val => val ? parseFloat(val).toFixed(2) : '')).render();
        }

        // 4. Chart CMI
        const cmiEl = document.querySelector("#cmi_chart_" + code);
        if (cmiEl) {
          new ApexCharts(cmiEl, commonAreaChartOptions('CMI', h.months, h.cmi, '#ef4444', 'ค่า CMI', val => val ? parseFloat(val).toFixed(2) : '')).render();
        }

        // 5. DataTables
        const tableEl = $('#table' + code + '_ipd');
        if (tableEl.length && $.fn.DataTable) {
          const dt = tableEl.DataTable({
            dom: 'rt',
            ordering: false,
            paging: false,
            info: false,
            lengthChange: false,
            language: { search: "ค้นหา:" },
            buttons: [{
              extend: 'excelHtml5',
              text: '<i class="bi bi-file-earmark-excel"></i> Excel',
              className: 'btn btn-success btn-sm rounded-pill px-3',
              title: 'ข้อมูลบริการผู้ป่วยใน IPD ' + h.hospname + ' ' + @json($yearName)
            }]
          });
          dt.buttons().container().appendTo('#btn-' + code + '-ipd');
        }
      });

      // Recalculate chart dimensions when switching tab
      document.querySelectorAll('button[data-bs-toggle="pill"]').forEach(tab => {
        tab.addEventListener('shown.bs.tab', () => {
          window.dispatchEvent(new Event('resize'));
        });
      });
    });
  </script>
@endpush
