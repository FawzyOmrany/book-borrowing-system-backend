<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response ; 
use App\Models\Category ; 

class CategoryController extends Controller
{
    public function store (Request $request ) {
        $fields = $request->validate([
            'name'=>'required|string|max:255|unique:categories,name' , 
        ]) ; 

        $category = Category::create([
            'name'=> $fields['name'] ,  
        ]) ; 

        return response()->json([
            'message' => 'category added successfully' , 
            'data' => [
                'id' => $category->id  , 
                'name' => $category->name ,
            ] 
        ], 201 ) ; 
    }

    public function index (Request $request ) {
        $categories = Category::query()
        ->withCount('books')
        ->when($request->filled('search') , function ($query) use ($request) {
            $search = trim($request->string('search')->toString());
            $query->where('name', 'like', "%{$search}%");
        }) 
        ->orderByDesc('books_count') 
        ->orderBy('name')
        ->get(['id','name']) ;
        
        return response()->json([
            'message' => 'Categories retrieved successfully ' , 
            'data' => [
                'categories' => $categories ,
            ]
        ],200) ; 

    }
    
}
