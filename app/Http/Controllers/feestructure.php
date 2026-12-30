<?php

namespace App\Http\Controllers;

use App\Models\ClassAvailable;
use App\Models\FeeStructure as ModelsFeeStructure;
use App\Models\Teacher;
use App\Services\AccountantContextService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class feestructure extends Controller
{
    public function __construct(private AccountantContextService $accountantContext)
    {
    }

    //display the fee structure management page
    public function viewFeeStructure()
    {

        //get the details of the logged in user
        //$details = $this->getUserDetails();

        //get the classes from the details
        //$classes = $details['classes'];

        //dump
        //dd($details);

        //get the fee structures of the school
        //$feeStructures = $this->getFeeStructures($details['school']->id);

        //get the custom fee structures for specific classes
        //$customFeeStructures = $this->getCustomFeeStructures($details['school']->id);


        /*
            THIS HAS TO BE CHANGED LATER TO DYNAMIC SCHOOL ID
            AS THIS IS NOT VALID LATER ON WHEN MULTI SCHOOL IS IMPLEMENTED

        */


        //temporarily require the data
        $schoolId = $this->accountantContext->requireSchoolId();
        $feeStructures = $this->getFeeStructures($schoolId);
        $customFeeStructures = $this->getCustomFeeStructures($schoolId);



        $totalOf = function ($s) {
            $t = (float) $s->tuition_fee + (float) $s->transport_fee + (float) $s->hostel_fee
                + (float) $s->library_fee + (float) $s->exam_fee;
            foreach ($s->dynamic_attributes['all_components'] ?? [] as $c) {
                $t += (float) ($c['amount'] ?? 0);
            }

            return $t;
        };
        $all = $feeStructures->concat($customFeeStructures);
        $sample = $feeStructures->first() ?? $customFeeStructures->first();
        $components = 0;
        if ($sample) {
            foreach (['tuition_fee', 'transport_fee', 'hostel_fee', 'library_fee', 'exam_fee'] as $f) {
                if ((float) $sample->$f > 0) {
                    $components++;
                }
            }
            $components += count($sample->dynamic_attributes['all_components'] ?? []);
        }
        $schoolClasses = ClassAvailable::active()->where('school_id', $schoolId)->orderBy('name')->get();
        $stats = [
            'classes' => $schoolClasses->count(),
            'components' => $components,
            'highest' => (float) ($all->max($totalOf) ?: 0),
        ];

        return view('AccountantPanel.fees.fee-structure' , [
            'feeStructures' => $feeStructures,
            'customFeeStructures' => $customFeeStructures,
            'totalFees' => 0,
            'schoolId' => $schoolId,
            'stats' => $stats,
            'schoolClasses' => $schoolClasses,
        ]);
    }
    

    //save the fee structure
    public function savefeestructure(Request $request)
    {

        try
        {
            $schoolId = $this->accountantContext->requireSchoolId();

            //validate the request
            $validated = $request->validate([
                'currency' => 'required|string|max:3',
                'tuition_fee' => 'required|numeric|min:0',
                'transport_fee' => 'nullable|numeric|min:0',
                'hostel_fee' => 'nullable|numeric|min:0',
                'library_fee' => 'nullable|numeric|min:0',
                'exam_fee' => 'nullable|numeric|min:0',
                'classes' => 'nullable|array',
                'classes.*' => ['integer', Rule::exists('class_availables', 'id')->where('school_id', $schoolId)],

                //custom fee components can be added here as an array
                'all_components' => 'nullable|array',
                'all_components.*.name' => 'required_with:all_components|string|max:100',
                'all_components.*.amount' => 'required_with:all_components|numeric|min:0',
                
                'specific_components' => 'nullable|array',
                'specific_components.*.name' => 'required_with:specific_components|string|max:100',
                'specific_components.*.amount' => 'required_with:specific_components|numeric|min:0',
            
            ]);

            $classes = $request->input('classes');
            $validated['all_components'] = $request->input('all_components'); // null when missing
            $validated['specific_components'] = $request->input('specific_components'); // null when missing
            $validated['for'] = (!empty($classes) && is_array($classes)) ? 'specific' : 'general';
            $validated['school_id'] = $schoolId;
            $validated['currency'] = $validated['currency'] ?? config('currency.code', 'TSH');

            try{

                //create and save validated data to the database

                //now check if there are custom components to be added
                //if so then do the below create operation and if not then create without dynamic attributes

                if (empty($validated['all_components']) && empty($validated['specific_components']) )
                {
                    //create without dynamic attributes
                    $feeStructure = ModelsFeeStructure::create($validated);
                    
                    //attach classes via pivot table if provided
                    if (!empty($classes) && is_array($classes)) {
                        $feeStructure->classes()->attach($classes);
                    }

                    return back()->with('success', 'Fee Structure saved successfully');
                }
                elseif($validated['all_components'] && empty($validated['specific_components']))
                {

                    //create with dynamic attributes
                    $feeStructure = ModelsFeeStructure::create(array_merge(
                        $validated,
                        [
                            'dynamic_attributes' => [
                                'all_components' => $validated['all_components'],
                            ],
                        ]
                    ));
                    
                    //attach classes via pivot table if provided
                    if (!empty($classes) && is_array($classes)) {
                        $feeStructure->classes()->attach($classes);
                    }
                }elseif(empty($validated['all_components']) && $validated['specific_components'])
                {
                    //create with dynamic attributes
                    $feeStructure = ModelsFeeStructure::create(array_merge(
                        $validated,
                        [
                            'dynamic_attributes' => [
                                'all_components' => $validated['all_components'],
                                'specific_components' => $validated['specific_components'],
                            ],
                        ]
                    ));
                    
                    //attach classes via pivot table if provided
                    if (!empty($classes) && is_array($classes)) {
                        $feeStructure->classes()->attach($classes);
                    }
                }

            }catch(\Exception $e)
            {
               //return back()->withErrors(['error' => 'Database error: ' . $e->getMessage()]);
                
                
                throw $e;
                dd($e->getMessage()); 
                
            }
            


        }
        catch (\Exception $e)
        {
           //return back()->withErrors(['error' => 'An error occurred while saving the fee structure: ' . $e->getMessage()]);
            
            
            throw $e;
            dd($e->getMessage()); 
            
        }
        
        return back()->with('success', 'Fee Structure saved successfully');

    }

    public function updateFeeStructure(Request $request, ModelsFeeStructure $feeStructure)
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        abort_unless((int) $feeStructure->school_id === $schoolId, 404);

        $validated = $request->validate([
            'currency' => 'required|string|max:10',
            'tuition_fee' => 'required|numeric|min:0',
            'transport_fee' => 'nullable|numeric|min:0',
            'hostel_fee' => 'nullable|numeric|min:0',
            'library_fee' => 'nullable|numeric|min:0',
            'exam_fee' => 'nullable|numeric|min:0',
            'all_components' => 'nullable|array',
            'all_components.*.name' => 'required_with:all_components|string|max:100',
            'all_components.*.amount' => 'required_with:all_components|numeric|min:0',
        ]);

        $attrs = $feeStructure->dynamic_attributes ?? [];
        if (array_key_exists('all_components', $validated)) {
            $attrs['all_components'] = $validated['all_components'] ?? [];
        }

        $feeStructure->update([
            'currency' => $validated['currency'],
            'tuition_fee' => $validated['tuition_fee'],
            'transport_fee' => $validated['transport_fee'] ?? 0,
            'hostel_fee' => $validated['hostel_fee'] ?? 0,
            'library_fee' => $validated['library_fee'] ?? 0,
            'exam_fee' => $validated['exam_fee'] ?? 0,
            'dynamic_attributes' => $attrs,
        ]);

        return back()->with('success', 'Fee structure updated.');
    }

    //obtain the personal and school details of the logged in user
    protected function getUserDetails()
    {
        //get the user id 
        $userId = auth()->id();

        //get the teacher of the user
        $teacher = Teacher::where('user_id', $userId)->first();

        //get teh school of teh teacher
        $school = $teacher->schools;

        //get the classes of the school
        $classes = $school->classAvailables()->active()->get();


        return [
            'userId' => $userId,
            'teacher' => $teacher,
            'school' => $school,
            'classes' => $classes,
        ];

    }

    public function exportFeeStructure()
    {
        $schoolId = $this->accountantContext->requireSchoolId();
        $rows = ModelsFeeStructure::where('school_id', $schoolId)->with('classes')->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Type', 'Classes', 'Tuition', 'Transport', 'Hostel', 'Library', 'Exam', 'Extra components', 'Total', 'Currency']);
            foreach ($rows as $s) {
                $extra = 0;
                $bits = [];
                foreach ($s->dynamic_attributes['all_components'] ?? [] as $c) {
                    $amt = (float) ($c['amount'] ?? 0);
                    $extra += $amt;
                    $bits[] = ($c['name'] ?? 'extra').'='.$amt;
                }
                $total = (float) $s->tuition_fee + (float) $s->transport_fee + (float) $s->hostel_fee
                    + (float) $s->library_fee + (float) $s->exam_fee + $extra;
                fputcsv($out, [
                    $s->for,
                    $s->classes->pluck('name')->filter()->implode('; ') ?: ($s->for === 'general' ? 'All' : ''),
                    $s->tuition_fee,
                    $s->transport_fee,
                    $s->hostel_fee,
                    $s->library_fee,
                    $s->exam_fee,
                    implode('; ', $bits),
                    $total,
                    $s->currency,
                ]);
            }
            fclose($out);
        }, 'fee-structures-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    //get the fee structures of a school
    protected function getFeeStructures($schoolId)
    {

        //get the fee structures of the school
        $feeStructures = ModelsFeeStructure::where('school_id', $schoolId)
                            ->where('for', 'general')
                            ->get();

        //return the fee structures
        return $feeStructures;

    }

    //get the fee structures for specific classes
    protected function getCustomFeeStructures($schoolId)
    {

        //get the fee structures of the school with related classes
        $customFeeStructures = ModelsFeeStructure::where('school_id', $schoolId)
                            ->where('for', 'specific')
                            ->with('classes')
                            ->get();

        //return the fee structures
        return $customFeeStructures;

    }



}
