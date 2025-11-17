<?php

return [
    [
        "method" => "GET",
        "route"  => "/categorias",
        "action" => "CategoriaController@index"
    ],

    [
        "method" => "GET",
        "route"  => "/categorias/{id}",
        "action" => "CategoriaController@show"
    ],

    [
        "method" => "POST",
        "route"  => "/categorias",
        "action" => "CategoriaController@create"
    ],

    [
        "method" => "PUT",
        "route"  => "/categorias/{id}",
        "action" => "CategoriaController@update"
    ],

    [
        "method" => "DELETE",
        "route"  => "/categorias/{id}",
        "action" => "CategoriaController@delete"
    ],
];
