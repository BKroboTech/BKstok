<?php

return [
    'ollama' => env('BKSTOK_OLLAMA_ENABLED', false) === true,
    'openai' => env('BKSTOK_OPENAI_ENABLED', false) === true,
];
