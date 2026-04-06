<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FinancialRecord;
use App\Models\User;
use Illuminate\Http\Request;

class FinancialRecordController extends Controller
{
    public function index(Request $request) {
        $query = $request->user()->financialRecords();

        // filter by type [income , expense]
        if($request->has('type')){
            $query->where('type',$request->type);
        }

        //filter by category
        if($request->has('category')){
            $query->where('category',
            'like',
            '%' . $request->category .'%');    
        }
        
        //filter by date
        if($request->has('start_date')){
            $query->whereDate('date','>=',$request->start_date);
        }
        
        if($request->has('end_date')){
            $query->whereDate('date','<=',$request->end_date);
        }

        // order by date 
        $records = $query->orderBy('date' , 'desc')->paginate(20);
        
        return response()->json($records);
        }

        
            
        //check if the user have permission to create record
        
        public function store(Request $request){
    try {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'type' => 'required|in:income,expense',
            'category' => 'required|string|max:100',
            'date' => 'required|date',
            'description' => 'nullable|string'
        ]);
        
        $validated['user_id'] = $request->user()->id;
        
        $record = FinancialRecord::create($validated);
        
        return response()->json($record, 201);
        
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}

        //edit record
        public function update(Request $request, $id)
{
    try {
        // البحث عن السجل
        $record = FinancialRecord::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();
        
        if (!$record) {
            return response()->json(['message' => 'Record not found'], 404);
        }
        
        // التحقق من الصلاحية
        if (!$request->user()->canEdit()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }
        
        // التحقق من البيانات
        $validated = $request->validate([
            'amount' => 'sometimes|numeric|min:0.01',
            'type' => 'sometimes|in:income,expense',
            'category' => 'sometimes|string|max:100',
            'date' => 'sometimes|date',
            'description' => 'nullable|string'
        ]);
        
        // التحديث
        $record->update($validated);
        
        return response()->json([
            'message' => 'Record updated successfully',
            'record' => $record
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'message' => 'Error: ' . $e->getMessage()
        ], 500);
    }
}
        // delete record
        public function destroy(Request $request , $id){
            
            //check if the user have permission to delete
            if(!$request->user()->canDelete()){
                return response()->json(['message' => 'You Do Not Have Permission To Delete Records'] , 403);
            }

            // find user id
            $record = FinancialRecord::where('user_id',$request->user()->id)
            ->where('id',$id)
            ->firstOrFail();
            
            // delete record
            $record->delete();

            return response()->json(['message' => 'Deleted Successfully'] );
        }

        //view all users
        public function allUsers(){
            $users = User::select(
                'id',
                'name',
                'email',
                'role',
                'is_active'  
            )->get();
            return response()->json($users,201);
        }
}


