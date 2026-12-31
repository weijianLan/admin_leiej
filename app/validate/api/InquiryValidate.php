<?php


namespace app\validate\api;


use think\Validate;

class InquiryValidate extends Validate
{
    protected $failException = true;

    protected $rule = [
        'name' => 'require|max:20',
        'c_id' => 'require',
        'description' => 'require|max:3000',
        'number' => 'require|integer',
        'price' => 'require|number',
        'deadline'=>'require',
        'link_name' => 'require|min:1|max:128',
        'email' => 'require'
    ];

    protected $message  =   [
        'name.require' => 'El nombre del producto es obligatorio',
        'name.max'     => 'El nombre del producto no puede superar los 25 caracteres',
        'c_id.require' => 'La categoría de producto es obligatoria',
        'description.require'  => 'La descripción del producto es obligatoria',
        'description.max'  => 'La descripción del producto no puede exceder los 25 caracteres',
        'number.require'  => 'La cantidad de producto es un entero',
        'number.integer'  => 'La cantidad de producto es un entero',
        'price.require'  => 'El importe debe ser rellenado',
        'deadline.require'  => 'Los plazos deben ser completados',
        'link_name.require'  => 'La persona de contacto debe ser rellenada',
        'email.require'  => 'Se requiere dirección de correo electrónico',
    ];
}
