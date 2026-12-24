<x-Account-sidebar>
  <x-slot name="title">Fee Structure</x-slot>
  
    <!-- Page Header -->
    <div class="mb-6 rounded-lg border border-indigo-100 bg-indigo-50 px-4 sm:px-6 py-4">
      <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between items-start gap-4">
        <div class="sm:flex-1">
          <h1 class="text-xl sm:text-2xl font-bold text-slate-900">Fee Structure</h1>
          <p class="text-xs sm:text-sm text-slate-700 mt-1">Manage and configure annual fee structure for all classes</p>
        </div>

        <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full sm:w-auto">
          <a href="{{ route('accounting.feeStructure.export') }}" class="w-full sm:w-auto px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100 hover:border-slate-300 transition-colors flex items-center gap-2 justify-center shadow-sm">
            <i data-lucide="download" class="w-4 h-4"></i>
            <span>Export</span>
          </a>

          <a href="{{ route('accounting.feeSettings')}}" class="w-full sm:w-auto px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100 hover:border-slate-300 transition-colors flex items-center gap-2 justify-center shadow-sm">
            <i data-lucide="settings" class="w-4 h-4"></i>
            <span>Settings</span>
          </a>

          <div class="w-full sm:w-auto">
            <button id="openEditStructureModal" class="w-full sm:w-auto px-3 sm:px-4 py-2 text-xs sm:text-sm font-medium text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 transition-colors flex items-center gap-2 justify-center shadow-sm">
              <i data-lucide="edit-3" class="w-4 h-4"></i>
              <span>Create Structure</span>
            </button>
          </div>
        </div>
      </div>
    </div>

    {{-- Flash messages --}}
    <div class="space-y-3 mb-6">
      @if(session('success'))
        <div class="flex items-start gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900 shadow-sm">
          <div class="mt-0.5 text-emerald-600">
            <i data-lucide="check-circle" class="w-5 h-5"></i>
          </div>
          <div class="flex-1">
            <p class="font-semibold">Success</p>
            <p class="text-sm">{{ session('success') }}</p>
          </div>
        </div>
      @endif

      @if(session('error'))
        <div class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-rose-900 shadow-sm">
          <div class="mt-0.5 text-rose-600">
            <i data-lucide="alert-octagon" class="w-5 h-5"></i>
          </div>
          <div class="flex-1">
            <p class="font-semibold">Error</p>
            <p class="text-sm">{{ session('error') }}</p>
          </div>
        </div>
      @endif

      @if ($errors->any())
        <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-amber-900 shadow-sm">
          <div class="mt-0.5 text-amber-600">
            <i data-lucide="alert-triangle" class="w-5 h-5"></i>
          </div>
          <div class="flex-1 space-y-1">
            <p class="font-semibold">Please check the following:</p>
            <ul class="list-disc list-inside text-sm space-y-0.5">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        </div>
      @endif
    </div>

    <!-- Info Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
      <div class="bg-white rounded-xl p-6 border border-indigo-100 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm text-slate-600 mb-1">Total Classes</p>
            <p class="text-2xl font-bold text-slate-900">{{ number_format($stats['classes'] ?? 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
            <i data-lucide="book-open" class="w-6 h-6 text-indigo-600"></i>
          </div>
        </div>
      </div>
      <div class="bg-white rounded-xl p-6 border border-indigo-100 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm text-slate-600 mb-1">Fee Components</p>
            <p class="text-2xl font-bold text-slate-900">{{ number_format($stats['components'] ?? 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-indigo-100 rounded-lg flex items-center justify-center">
            <i data-lucide="layers" class="w-6 h-6 text-indigo-600"></i>
          </div>
        </div>
      </div>
      <div class="bg-white rounded-xl p-6 border border-green-100 shadow-sm">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-sm text-slate-600 mb-1">Highest Fee</p>
            <p class="text-2xl font-bold text-slate-900">{{ money_format_app($stats['highest'] ?? 0) }}</p>
          </div>
          <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
            <i data-lucide="trending-up" class="w-6 h-6 text-green-600"></i>
          </div>
        </div>
      </div>
    </div>

    <!-- Fee Structure -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
      <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
        <div>
          <h2 class="text-base sm:text-lg font-semibold text-slate-900 flex items-center gap-2">
            <span class="w-1 h-6 bg-indigo-600 rounded"></span>
            General Fee Structure
          </h2>
          <p class="text-sm text-slate-600">Applies to all classes</p>
        </div>
        @php $generalStructure = $feeStructures->first(); @endphp
        @if($generalStructure)
        <button type="button" class="edit-class-btn px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors flex items-center gap-2"
          data-id="{{ $generalStructure->id }}"
          data-label="General Fee Structure"
          data-currency="{{ $generalStructure->currency }}"
          data-tuition="{{ $generalStructure->tuition_fee }}"
          data-transport="{{ $generalStructure->transport_fee }}"
          data-hostel="{{ $generalStructure->hostel_fee }}"
          data-library="{{ $generalStructure->library_fee }}"
          data-exam="{{ $generalStructure->exam_fee }}"
          data-customs='@json($generalStructure->dynamic_attributes['all_components'] ?? [])'>
          <i data-lucide="edit-2" class="w-4 h-4"></i>
          <span>Edit</span>
        </button>
        @endif
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="bg-indigo-50 border-b border-indigo-100">
            <tr>
              <th class="px-6 py-3 font-semibold text-indigo-900">Fee Component</th>
              <th class="px-6 py-3 font-semibold text-indigo-900 text-right">Amount</th>
              <th class="px-6 py-3 font-semibold text-indigo-900">Currency</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">

            {{-- 
                this is where we will loop through the fee structure values from the database
            --}}

            {{-- check if the feeStructure variable is not empty
                then display the fee structure values
            --}}

            @if ($feeStructures && $feeStructures->isNotEmpty())

              {{-- loop through the fee structures --}}
              @foreach ($feeStructures as $structure)

                {{-- empty the total after every iteation --}}

                @php
                  $totalFees = 0;
                @endphp

                {{-- display the tuition fee first --}}

                <tr class="hover:bg-indigo-50 transition-colors">
                  <td class="px-6 py-4 font-medium text-slate-900">Tuition Fee</td>
                  <td class="px-6 py-4 text-slate-700 text-right">{{ number_format($structure->tuition_fee, 3, '.', ',') }}</td>
                  <td class="px-6 py-4 text-slate-700">{{ $structure->currency }}</td>

                  {{-- add the total number of the fees --}}
                  @php
                    $totalFees += $structure->tuition_fee;
                  @endphp

                </tr>

                {{-- now check for other table columns if they exists and display their contents --}}
                @foreach (['transport_fee' => 'Transport Fee', 'library_fee' => 'Library Fee', 'exam_fee' => 'Exam Fee', 'hostel_fee' => 'Hostel Fee'] as $field => $label)

                  @if ($structure->$field)
                    <tr class="hover:bg-indigo-50 transition-colors">
                      <td class="px-6 py-4 font-medium text-slate-900">{{ $label }}</td>
                      <td class="px-6 py-4 text-slate-700 text-right">{{ number_format($structure->$field, 3, '.', ',') }}</td>
                      <td class="px-6 py-4 text-slate-700">{{ $structure->currency }}</td>

                      {{-- add the total number of the fees --}}
                      @php
                        $totalFees += $structure->$field;
                      @endphp

                    </tr>
                  @endif

                @endforeach


                {{-- now check for the json file to display --}}
                @if (!empty($structure->dynamic_attributes['all_components']))
                  @foreach ($structure->dynamic_attributes['all_components'] as $component)
                    <tr class="hover:bg-indigo-50 transition-colors">
                      <td class="px-6 py-4 font-medium text-slate-900">
                        {{ $component['name'] }}
                        <span class="text-xs text-indigo-600">(Custom)</span>
                      </td>
                      <td class="px-6 py-4 text-slate-700 text-right">{{ number_format($component['amount'], 3, '.', ',') }}</td>
                      <td class="px-6 py-4 text-slate-700">{{ $structure->currency }}</td>

                      {{-- add the total number of the fees --}}
                      @php
                        $totalFees += $component['amount'];
                      @endphp

                    </tr>
                  @endforeach
                @endif

                {{-- finally display the total --}}

                <tr class="bg-indigo-50">
                  <td class="px-6 py-4 font-semibold text-slate-900">Total</td>
                  <td class="px-6 py-4 font-semibold text-slate-900 text-right">{{ number_format($totalFees, 3, '.', ',') }}</td>
                  <td class="px-6 py-4">{{ $structure->currency }} </td>
                </tr>
              
              @endforeach

            {{-- if there is no data yet --}}
            @else
              <tr>
                <td colspan="3" class="px-6 py-4 text-center text-slate-500">
                  No fee structure defined yet.
                </td>
              </tr>


            @endif

            
            

          </tbody>
        </table>
      </div>
    </div>

    <!-- Fee Structure by Class -->
    <div class="mt-8">
      <div class="mb-6">
        <h2 class="text-base sm:text-lg font-semibold text-slate-900 flex items-center gap-2">
          <span class="w-1 h-6 bg-indigo-600 rounded"></span>
          Fee Structure by Class
        </h2>
        <p class="text-sm text-slate-600 mt-1">Each class can have different fee components applied</p>
      </div>

      


          {{-- check if the customfeestructure is given
                then display the custom fee structure for classes in it
          --}}

          {{-- checking it here so as every specific to have its own table --}}

          @if ($customFeeStructures && $customFeeStructures->isNotEmpty())

            {{-- loop through the custom fee structures --}}

            @foreach ( $customFeeStructures as $customStructure )

            {{-- reset variable in every new iteration --}}
            @php
              $totalFees = 0;
            @endphp

            <!-- Class 10 Card -->
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm mb-6">
              <div class="px-6 py-4 border-b border-slate-200 bg-indigo-50 flex items-center justify-between">
                <h3 class="font-semibold text-slate-800">{{ $customStructure->classes->pluck('name')->join(', ') ?: 'No classes' }}</h3>
                <button type="button" class="edit-class-btn px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition-colors flex items-center gap-2"
                  data-id="{{ $customStructure->id }}"
                  data-label="{{ $customStructure->classes->pluck('name')->join(', ') ?: 'No classes' }}"
                  data-currency="{{ $customStructure->currency }}"
                  data-tuition="{{ $customStructure->tuition_fee }}"
                  data-transport="{{ $customStructure->transport_fee }}"
                  data-hostel="{{ $customStructure->hostel_fee }}"
                  data-library="{{ $customStructure->library_fee }}"
                  data-exam="{{ $customStructure->exam_fee }}"
                  data-customs='@json($customStructure->dynamic_attributes['all_components'] ?? [])'>
                  <i data-lucide="edit-2" class="w-4 h-4"></i>
                  <span>Edit</span>
                </button>
              </div>
              <div class="overflow-x-auto">
              

              <table class="w-full text-left text-sm">
                <thead class="bg-indigo-50 border-b border-indigo-100">
                  <tr>
                    <th class="px-6 py-3 font-semibold text-indigo-900">Fee Component</th>
                    <th class="px-6 py-3 font-semibold text-indigo-900 text-right">Amount</th>
                    <th class="px-6 py-3 font-semibold text-indigo-900">Currency</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">

                  <tr class="hover:bg-indigo-50 transition-colors">
                    <td class="px-6 py-3 text-slate-800">Tuition Fee</td>
                    <td class="px-6 py-3 text-slate-700 text-right">{{ number_format($customStructure->tuition_fee , 3, '.', ',') }}</td>
                    <td class="px-6 py-3 text-slate-700">TSH</td>

                    {{-- add the total number of the fees --}}

                    @php
                      $totalFees += $customStructure->tuition_fee;
                    @endphp

                  </tr>

                  {{-- now check for other table columns if they exists and display their contents --}}
                  @foreach (['transport_fee' => 'Transport Fee', 'library_fee' => 'Library Fee', 'exam_fee' => 'Exam Fee', 'hostel_fee' => 'Hostel Fee'] as $field => $label)
                    @if ($customStructure->$field)
                      <tr class="hover:bg-indigo-50 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-900">{{ $label }}</td>
                        <td class="px-6 py-4 text-slate-700 text-right">{{ number_format($customStructure->$field, 3, '.', ',') }}</td>
                        <td class="px-6 py-4 text-slate-700">{{ $customStructure->currency }}</td>
                        {{-- add the total number of the fees --}}

                        @php
                          $totalFees += $customStructure->$field;
                        @endphp

                      </tr>
                    @endif

                  @endforeach

                  {{-- now check for the json file to display --}}
                  @if (!empty($customStructure->dynamic_attributes['all_components']))
                    @foreach ($customStructure->dynamic_attributes['all_components'] as $component)
                      <tr class="hover:bg-indigo-50 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-900">
                          {{ $component['name'] }}
                          <span class="text-xs text-indigo-600">(Custom)</span>
                        </td>
                        <td class="px-6 py-4 text-slate-700 text-right">{{ number_format($component['amount'], 3, '.', ',') }}</td>
                        <td class="px-6 py-4 text-slate-700">{{ $customStructure->currency }}</td>

                        {{-- add the total number of the fees --}}
                        @php
                          $totalFees += $component['amount'];
                        @endphp

                      </tr>
                    @endforeach
                  @endif

                  {{-- finally display the total --}}
                  <tr class="bg-indigo-50">
                    <td class="px-6 py-4 font-semibold text-slate-900">Total</td>
                    <td class="px-6 py-4 font-semibold text-slate-900 text-right">{{ number_format($totalFees, 3, '.', ',') }}</td>
                    <td class="px-6 py-4">{{ $customStructure->currency }} </td>
                  </tr>
                  
                </tbody>
              </table>
              
                </div>
              </div>

            @endforeach
          @else
            <div class="p-6 text-center text-slate-500">
              No custom fee structure defined for Class 10.
            </div>

              </div>
        </div>
          @endif

          
        


    </div>

  </main>

</x-Account-sidebar>


<!-- Settings moved to a full page: see fee-settings.blade.php -->

<!-- Edit Class Fee Modal -->
<div id="editClassFeeModal" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/50 p-4 overflow-y-auto hidden">
  <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl overflow-hidden flex flex-col my-auto" style="max-height: 90vh;">
    <!-- Header -->
    <div class="flex items-center justify-between px-6 py-4 bg-indigo-50 border-b border-indigo-100 text-slate-900">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center">
          <i data-lucide="edit-3" class="w-5 h-5"></i>
        </div>
        <div>
          <h2 class="text-lg font-bold">Edit Fee Structure</h2>
          <p class="text-sm text-slate-600" id="editModalClassName">Class Name</p>
        </div>
      </div>
      <button id="closeEditClassModal" type="button" class="text-slate-500 hover:text-slate-700 p-2 rounded-lg hover:bg-slate-100 transition-colors">
        <i data-lucide="x" class="w-6 h-6"></i>
      </button>
    </div>

    <!-- Body -->
    <div class="px-6 py-6 flex-1 overflow-y-auto">
      <form id="editClassFeeForm" method="POST" action="#" class="space-y-6">
        @csrf
        <!-- Currency Selection -->
        <div>
          <label for="editCurrency" class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
            <i data-lucide="coins" class="w-4 h-4 text-indigo-600"></i>
            Currency
          </label>
          <select id="editCurrency" name="currency" class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
            <option value="TSH">TSH (Tanzanian Shilling)</option>
            <option value="USD">USD (US Dollar)</option>
            <option value="EUR">EUR (Euro)</option>
            <option value="KES">KES (Kenyan Shilling)</option>
          </select>
        </div>

        <!-- Fee Fields -->
        <div class="space-y-4">
          <p class="text-sm font-semibold text-slate-700">Fee Components</p>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label for="editTuition" class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
                <i data-lucide="graduation-cap" class="w-4 h-4 text-indigo-600"></i>
                Tuition Fee
              </label>
              <input type="number" id="editTuition" name="tuition_fee" class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0" min="0" step="0.01">
            </div>

            <div id="wrapTransport" data-core>
              <label for="editTransport" class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
                <i data-lucide="bus" class="w-4 h-4 text-sky-600"></i>
                Transport Fee
              </label>
              <input type="number" id="editTransport" name="transport_fee" class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0" min="0" step="0.01">
            </div>

            <div id="wrapHostel" data-core>
              <label for="editHostel" class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
                <i data-lucide="home" class="w-4 h-4 text-amber-600"></i>
                Hostel Fee
              </label>
              <input type="number" id="editHostel" name="hostel_fee" class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0" min="0" step="0.01">
            </div>

            <div id="wrapLibrary" data-core>
              <label for="editLibrary" class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
                <i data-lucide="library" class="w-4 h-4 text-emerald-600"></i>
                Library Fee
              </label>
              <input type="number" id="editLibrary" name="library_fee" class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0" min="0" step="0.01">
            </div>

            <div id="wrapExam" data-core>
              <label for="editExam" class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
                <i data-lucide="file-check" class="w-4 h-4 text-rose-600"></i>
                Exam Fee
              </label>
              <input type="number" id="editExam" name="exam_fee" class="w-full border border-slate-300 rounded-lg px-4 py-2.5 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" placeholder="0" min="0" step="0.01">
            </div>

            <div id="editCustomFees" class="contents"></div>

            <div class="md:col-span-2 flex flex-wrap items-end gap-2">
              <select id="editAddSelect" class="border border-slate-300 rounded-lg px-3 py-2 text-sm"></select>
              <button type="button" id="editAddBtn" class="px-3 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 rounded-lg hover:bg-indigo-100">Add component</button>
            </div>

            <div class="flex items-end">
              <div class="w-full">
                <label class="block text-sm font-semibold text-slate-700 mb-2 flex items-center gap-2">
                  <i data-lucide="calculator" class="w-4 h-4 text-slate-600"></i>
                  Total Fee
                </label>
                <div class="w-full bg-indigo-50 border border-indigo-300 rounded-lg px-4 py-2.5 text-lg font-bold text-indigo-900" id="editTotalDisplay">{{ config('currency.symbol', 'Tsh') }} 0</div>
              </div>
            </div>
          </div>
        </div>
      </form>
    </div>

    <!-- Footer -->
    <div class="px-6 py-4 border-t border-slate-200 flex justify-end gap-3 bg-slate-50">
      <button id="cancelEditClassModal" type="button" class="px-5 py-2.5 rounded-lg bg-white border border-slate-300 text-slate-700 hover:bg-slate-100 font-medium transition-colors flex items-center gap-2">
        <i data-lucide="x" class="w-4 h-4"></i>
        Cancel
      </button>
      <button id="saveEditClassFee" type="submit" form="editClassFeeForm" class="px-5 py-2.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-medium shadow-sm transition-colors flex items-center gap-2">
        <i data-lucide="check" class="w-4 h-4"></i>
        Save Changes
      </button>
    </div>
  </div>
</div>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    if (window.lucide) lucide.createIcons();

    // Auto-dismiss flash messages after 5 seconds
    document.querySelectorAll('.space-y-3.mb-6 > div').forEach(message => {
      setTimeout(() => {
        message.style.transition = 'opacity 0.5s ease-out';
        message.style.opacity = '0';
        setTimeout(() => message.remove(), 500);
      }, 5000);
    });

    // DOM Elements
    const editClassModal = document.getElementById('editClassFeeModal');
    const feeStructureModal = document.getElementById('feeStructureModal');
    const editForm = document.getElementById('editClassFeeForm');
    const updateUrl = @json(route('accounting.feeStructure.update', ['feeStructure' => 0]));

    const closeEditModal = () => {
      editClassModal.classList.add('hidden');
    };

    const customBox = document.getElementById('editCustomFees');
    const addSelect = document.getElementById('editAddSelect');
    const addBtn = document.getElementById('editAddBtn');
    const cores = [
      { wrap: document.getElementById('wrapTransport'), input: document.getElementById('editTransport'), label: 'Transport Fee' },
      { wrap: document.getElementById('wrapHostel'), input: document.getElementById('editHostel'), label: 'Hostel Fee' },
      { wrap: document.getElementById('wrapLibrary'), input: document.getElementById('editLibrary'), label: 'Library Fee' },
      { wrap: document.getElementById('wrapExam'), input: document.getElementById('editExam'), label: 'Exam Fee' },
    ];
    const esc = (s) => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    let customI = 0;

    const unusedCores = () => cores.filter(c => c.wrap.classList.contains('hidden'));

    const syncAddBar = () => {
      const unused = unusedCores();
      addSelect.innerHTML = '';
      if (unused.length) {
        unused.forEach((c, i) => addSelect.appendChild(new Option(c.label, String(i))));
        addSelect.classList.remove('hidden');
        addBtn.textContent = 'Add component';
      } else {
        addSelect.classList.add('hidden');
        addBtn.textContent = 'Add custom component';
      }
    };

    const calculateTotal = () => {
      let total = ['editTuition', 'editTransport', 'editHostel', 'editLibrary', 'editExam']
        .reduce((sum, id) => sum + (parseFloat(document.getElementById(id).value) || 0), 0);
      customBox.querySelectorAll('.edit-custom-amt').forEach(el => { total += parseFloat(el.value) || 0; });
      document.getElementById('editTotalDisplay').textContent = @json(config('currency.symbol', 'Tsh')) + ' ' + total.toLocaleString('en-US');
    };

    const addCustomRow = (name, amount) => {
      const i = customI++;
      customBox.insertAdjacentHTML('beforeend',
        '<div><label class="block text-sm font-semibold text-slate-700 mb-2">Custom</label>' +
        '<input type="text" name="all_components[' + i + '][name]" value="' + esc(name || '') + '" placeholder="Name" class="mb-2 w-full border border-slate-300 rounded-lg px-4 py-2.5" required>' +
        '<input type="number" name="all_components[' + i + '][amount]" class="edit-custom-amt w-full border border-slate-300 rounded-lg px-4 py-2.5" min="0" step="0.01" value="' + (amount ?? 0) + '"></div>');
    };

    const fillCustoms = (list) => {
      customBox.innerHTML = '';
      customI = 0;
      (list || []).forEach(c => addCustomRow(c.name, c.amount));
    };

    addBtn.addEventListener('click', () => {
      const unused = unusedCores();
      if (unused.length) {
        const c = unused[parseInt(addSelect.value, 10)] || unused[0];
        c.wrap.classList.remove('hidden');
        c.input.focus();
        syncAddBar();
        return;
      }
      addCustomRow('', 0);
      calculateTotal();
    });

    document.querySelectorAll('.edit-class-btn').forEach(btn => {
      btn.addEventListener('click', function() {
        if (!this.dataset.id) return;
        editForm.action = updateUrl.replace(/\/0(\/?)$/, '/' + this.dataset.id + '$1');
        document.getElementById('editModalClassName').textContent = this.dataset.label || '';
        document.getElementById('editCurrency').value = this.dataset.currency || 'TSH';
        document.getElementById('editTuition').value = this.dataset.tuition || 0;
        document.getElementById('editTransport').value = this.dataset.transport || 0;
        document.getElementById('editHostel').value = this.dataset.hostel || 0;
        document.getElementById('editLibrary').value = this.dataset.library || 0;
        document.getElementById('editExam').value = this.dataset.exam || 0;
        cores.forEach(c => {
          c.wrap.classList.toggle('hidden', !(parseFloat(c.input.value) > 0));
        });
        let customs = [];
        try { customs = JSON.parse(this.getAttribute('data-customs') || '[]'); } catch (e) {}
        fillCustoms(customs);
        syncAddBar();
        calculateTotal();
        editClassModal.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
      });
    });

    // Close edit class modal
    document.querySelectorAll('#closeEditClassModal, #cancelEditClassModal').forEach(btn => {
      btn.addEventListener('click', closeEditModal);
    });
    editClassModal.addEventListener('click', e => { if (e.target === editClassModal) closeEditModal(); });

    // Auto-calculate total on input change
    ['editTuition', 'editTransport', 'editHostel', 'editLibrary', 'editExam'].forEach(id => {
      document.getElementById(id).addEventListener('input', calculateTotal);
    });
    customBox.addEventListener('input', calculateTotal);

    // Fee structure modal controls
    const openStructureBtn = document.getElementById('openEditStructureModal');
    if (openStructureBtn && feeStructureModal) {
      openStructureBtn.addEventListener('click', () => feeStructureModal.style.display = 'flex');
      
      ['closeFeeStructureModal', 'closeFeeStructureModalBottom'].forEach(id => {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', () => feeStructureModal.style.display = 'none');
      });
      
      feeStructureModal.addEventListener('click', e => {
        if (e.target === feeStructureModal) feeStructureModal.style.display = 'none';
      });
    }

    // Settings moved to dedicated page (`fee-settings.blade.php`) — modal handlers removed.
  });
</script>

@include('AccountantPanel.fees.feeStructureModal', ['schoolId' => $schoolId ?? null, 'schoolClasses' => $schoolClasses ?? collect()])


