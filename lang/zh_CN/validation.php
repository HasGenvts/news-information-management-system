<?php

/*
|--------------------------------------------------------------------------
| 校验提示（简体中文）
|--------------------------------------------------------------------------
| 覆盖本项目用到的规则；未列出的规则由 fallback_locale（en）兜底。
*/

return [

    'accepted' => '必须接受:attribute。',
    'alpha' => ':attribute只能包含字母。',
    'alpha_dash' => ':attribute只能包含字母、数字、短横线和下划线。',
    'alpha_num' => ':attribute只能包含字母和数字。',
    'array' => ':attribute必须是数组。',
    'between' => [
        'array' => ':attribute只能有 :min 到 :max 项。',
        'file' => ':attribute必须在 :min 到 :max KB 之间。',
        'numeric' => ':attribute必须在 :min 到 :max 之间。',
        'string' => ':attribute的长度必须在 :min 到 :max 个字符之间。',
    ],
    'boolean' => ':attribute必须是布尔值。',
    'confirmed' => '两次输入的:attribute不一致。',
    'current_password' => '当前密码不正确。',
    'date' => ':attribute不是有效的日期。',
    'date_format' => ':attribute的格式必须是 :format。',
    'different' => ':attribute和 :other 不能相同。',
    'digits' => ':attribute必须是 :digits 位数字。',
    'email' => ':attribute不是有效的邮箱地址。',
    'exists' => '所选的:attribute不存在。',
    'in' => '所选的:attribute不合法。',
    'integer' => ':attribute必须是整数。',
    'max' => [
        'array' => ':attribute最多只能有 :max 项。',
        'file' => ':attribute不能大于 :max KB。',
        'numeric' => ':attribute不能大于 :max。',
        'string' => ':attribute不能超过 :max 个字符。',
    ],
    'min' => [
        'array' => ':attribute至少要有 :min 项。',
        'file' => ':attribute不能小于 :min KB。',
        'numeric' => ':attribute不能小于 :min。',
        'string' => ':attribute至少要有 :min 个字符。',
    ],
    'not_in' => '所选的:attribute不合法。',
    'nullable' => ':attribute可以为空。',
    'numeric' => ':attribute必须是数字。',
    'present' => ':attribute必须存在。',
    'regex' => ':attribute的格式不正确。',
    'required' => ':attribute不能为空。',
    'required_if' => '当 :other 为 :value 时，:attribute不能为空。',
    'required_with' => '当 :values 存在时，:attribute不能为空。',
    'same' => ':attribute必须和 :other 相同。',
    'size' => [
        'array' => ':attribute必须包含 :size 项。',
        'file' => ':attribute必须是 :size KB。',
        'numeric' => ':attribute必须是 :size。',
        'string' => ':attribute必须是 :size 个字符。',
    ],
    'string' => ':attribute必须是字符串。',
    'unique' => ':attribute已经存在，请换一个。',
    'url' => ':attribute不是有效的网址。',

    /*
    |--------------------------------------------------------------------------
    | 字段中文名
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'username' => '登录账号',
        'name' => '姓名',
        'password' => '密码',
        'password_confirmation' => '确认密码',
        'student_no' => '学号',
        'class_name' => '班级',
        'course_id' => '课程',
        'teacher_id' => '授课教师',
        'description' => '课程简介',
        'usual_score' => '平时成绩',
        'midterm_score' => '期中成绩',
        'lab_score' => '实验成绩',
        'final_score' => '期末成绩',
        'usual' => '平时权重',
        'midterm' => '期中权重',
        'lab' => '实验权重',
        'final' => '期末权重',
        'course_name' => '课程名称',
    ],

];