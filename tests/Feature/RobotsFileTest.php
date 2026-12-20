<?php

it('keeps robots under application control', function () {
    expect(is_file(public_path('robots.txt')))->toBeFalse();
});
