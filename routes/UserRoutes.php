<?php

return [
    [
        "method" => "POST",
        "route"  => "/usuarios/register",
        "action" => "UsuarioController@create"
    ],

    [
        "method" => "POST",
        "route"  => "/usuarios/login",
        "action" => "UsuarioController@login"
    ],

    [
        "method" => "GET",
        "route"  => "/usuarios/me",
        "middleware" => "auth",
        "action" => "UsuarioController@me"
    ],
];
