<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Car;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 컨테이너를 다시 띄워도 중복으로 들어가지 않게 한다
        if (User::exists()) {
            return;
        }

        // 계정 (비밀번호는 모두 "password")
        $accounts = [
            ['김하나', 'customer1@example.com', Role::Customer],
            ['이두리', 'customer2@example.com', Role::Customer],
            ['박세종', 'dealer1@example.com', Role::Dealer],
            ['최네오', 'dealer2@example.com', Role::Dealer],
            ['관리자', 'admin@example.com', Role::Admin],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            User::create(['name' => $name, 'email' => $email, 'password' => 'password', 'role' => $role]);
        }

        // 차량 5종과 옵션 (가격은 예시용 임의 값)
        $cars = [
            ['현대', '아반떼', 22_000_000, ['선루프' => 500_000, '내비게이션' => 900_000]],
            ['현대', '쏘나타', 29_000_000, ['선루프' => 600_000, '운전자 보조' => 1_200_000]],
            ['기아', 'K5', 28_000_000, ['선루프' => 600_000, '프리미엄 사운드' => 800_000]],
            ['기아', '쏘렌토', 37_000_000, ['파노라마 선루프' => 1_100_000, '3열 시트' => 700_000, '운전자 보조' => 1_300_000]],
            ['제네시스', 'G80', 58_000_000, ['파노라마 선루프' => 1_400_000, '뒷좌석 컴포트' => 2_500_000]],
        ];

        foreach ($cars as [$brand, $name, $basePrice, $options]) {
            $car = Car::create(['brand' => $brand, 'name' => $name, 'base_price' => $basePrice]);

            foreach ($options as $optionName => $price) {
                $car->options()->create(['name' => $optionName, 'price' => $price]);
            }
        }
    }
}
