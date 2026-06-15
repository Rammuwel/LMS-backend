<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    //

    protected $guarded = [];

    protected $appends = ['course_small_image'];

    function getCourseSmallImageAttribute(){
        if($this->image == ''){
           return '';
        }
        return asset('uploads/course/small/'.$this->image);
    }

    public function chapters(){
        return $this->hasMany(Chapter::class);
    }
    public function outcomes(){
        return $this->hasMany(Outcome::class);
    }
    public function requirements(){
        return $this->hasMany(Requirement::class);
    }

    public function label(){
        return $this->belongsTo(Label::class);
    }

    public function category(){
        return $this->belongsTo(Category::class);
    }

    public function language(){
        return $this->belongsTo(Language::class);
    }       
    public function reviews(){
        return $this->hasMany(Review::class);
    }      
    public function endrollments(){
        return $this->hasMany(Endrollment::class);
    }      
}
