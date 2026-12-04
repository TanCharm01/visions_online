<?php

test('home page renders with the brand and search', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Your stylist.', false)
        ->assertSee('Find stylists')
        ->assertSee('Booked in four steps.');
});
