<?php

namespace app\common\repositories\store\shipping;

use DomainException;
use think\facade\Db;

class InfluencerProfileRepository
{
    public const PLATFORMS = ['TikTok', 'Facebook', 'Kol', 'Affiliate', 'Youtube', 'Instagram'];

    public function agreement(): array
    {
        $agreement = Db::name('influencer_agreement')->where('agreement_id', 1)->find() ?: [];
        return [
            'agreement_id' => 1,
            'content_spanish' => (string)($agreement['content_spanish'] ?? ''),
            'content_english' => (string)($agreement['content_english'] ?? ''),
            'content_chinese' => (string)($agreement['content_chinese'] ?? $agreement['content'] ?? ''),
            'update_time' => $agreement['update_time'] ?? null
        ];
    }

    public function saveAgreement(array $contents): void
    {
        foreach (['spanish', 'english', 'chinese'] as $language) {
            if (trim((string)($contents['content_' . $language] ?? '')) === '') {
                throw new DomainException('西班牙语、英语和中文协议内容均不能为空');
            }
        }
        $data = [
            'content_spanish' => (string)$contents['content_spanish'],
            'content_english' => (string)$contents['content_english'],
            'content_chinese' => (string)$contents['content_chinese'],
            'update_time' => date('Y-m-d H:i:s')
        ];
        if (Db::name('influencer_agreement')->where('agreement_id', 1)->find()) {
            Db::name('influencer_agreement')->where('agreement_id', 1)->update($data);
        } else {
            $data['agreement_id'] = 1;
            Db::name('influencer_agreement')->insert($data);
        }
    }

    public function acceptAgreement(int $influencerId, string $language, string $ip): void
    {
        $agreement = $this->agreement();
        if (!in_array($language, ['spanish', 'english', 'chinese'], true)) {
            throw new DomainException('协议语言无效');
        }
        if (trim($agreement['content_' . $language]) === '') {
            throw new DomainException('当前语言的合作协议尚未配置');
        }
        $acceptance = [
            'influencer_id' => $influencerId,
            'agreement_version' => '',
            'language' => $language,
            'accepted_at' => date('Y-m-d H:i:s'),
            'ip' => substr($ip, 0, 45)
        ];
        $exists = Db::name('influencer_agreement_acceptance')
            ->where('influencer_id', $influencerId)
            ->where('agreement_version', '')
            ->find();
        if ($exists) {
            Db::name('influencer_agreement_acceptance')
                ->where('acceptance_id', $exists['acceptance_id'])
                ->update($acceptance);
        } else {
            Db::name('influencer_agreement_acceptance')->insert($acceptance);
        }
    }

    public function influencerAgreement(int $influencerId): array
    {
        $agreement = $this->agreement();
        $language = get_multi_lang();
        $acceptance = Db::name('influencer_agreement_acceptance')
            ->where('influencer_id', $influencerId)
            ->order('accepted_at desc')
            ->field('language,accepted_at')
            ->find() ?: [];
        return $this->localizedAgreement($agreement, $language) + [
            'accepted' => !empty($acceptance),
            'accepted_at' => $acceptance['accepted_at'] ?? null,
            'accepted_language' => $acceptance['language'] ?? ''
        ];
    }

    public function localizedAgreement(array $agreement, string $language): array
    {
        if (!in_array($language, ['spanish', 'english', 'chinese'], true)) {
            $language = 'spanish';
        }
        $contents = [
            'spanish' => (string)$agreement['content_spanish'],
            'english' => (string)$agreement['content_english'],
            'chinese' => (string)$agreement['content_chinese']
        ];
        return [
            'language' => $language,
            'content' => $contents[$language],
            'contents' => $contents
        ];
    }

    public function profile(int $influencerId): array
    {
        $influencer = Db::name('influencer')
            ->where('influencer_id', $influencerId)
            ->field('influencer_id,name,email,phone,country,channel,social_media_link')
            ->find();
        if (!$influencer) {
            throw new DomainException('达人信息不存在');
        }
        $profile = Db::name('influencer_profile')->where('influencer_id', $influencerId)->find() ?: [];
        $channels = json_decode((string)($profile['channels_json'] ?? ''), true);
        unset($profile['channels_json']);
        $profile['channels'] = is_array($channels) ? $channels : array_values(array_filter([(string)$influencer['channel']]));
        $profile['has_payout_profile'] = !empty($profile['account_holder']) && !empty($profile['clabe']);
        $profile['has_sample_address'] = !empty($profile['sample_recipient_name']) && !empty($profile['sample_street']);
        $profile['clabe_masked'] = empty($profile['clabe']) ? '' : str_repeat('*', 14) . substr((string)$profile['clabe'], -4);
        unset($profile['clabe']);
        return [
            'basic' => $influencer,
            'profile' => $profile,
            'social_accounts' => $this->socialAccounts($influencerId)
        ];
    }

    public function saveBasic(int $influencerId, array $data): void
    {
        $basic = [];
        foreach (['name', 'phone', 'country'] as $field) {
            if (array_key_exists($field, $data)) {
                $basic[$field] = trim((string)$data[$field]);
            }
        }
        if (isset($basic['name']) && $basic['name'] === '') {
            throw new DomainException('姓名不能为空');
        }
        $channelsWereProvided = array_key_exists('channels', $data) || isset($data['channel']);
        $channels = $data['channels'] ?? [];
        if (!is_array($channels)) {
            throw new DomainException('社媒平台格式无效');
        }
        $channels = array_values(array_unique(array_filter(array_map('strval', $channels))));
        if (array_diff($channels, self::PLATFORMS)) {
            throw new DomainException('社媒平台无效');
        }
        if (isset($data['channel'])) {
            $channel = trim((string)$data['channel']);
            if (!in_array($channel, self::PLATFORMS, true)) {
                throw new DomainException('主要社媒平台无效');
            }
            $basic['channel'] = $channel;
            if (!$channels) {
                $channels = [$channel];
            }
        }
        if ($basic) {
            Db::name('influencer')->where('influencer_id', $influencerId)->update($basic);
        }
        if ($channelsWereProvided) {
            $this->upsertProfile($influencerId, [
                'channels_json' => json_encode($channels, JSON_UNESCAPED_UNICODE)
            ]);
        }
    }

    public function savePayoutProfile(int $influencerId, array $data): void
    {
        $holder = trim((string)($data['account_holder'] ?? ''));
        $clabe = trim((string)($data['clabe'] ?? ''));
        $rfc = strtoupper(trim((string)($data['rfc'] ?? '')));
        $bank = trim((string)($data['bank_name'] ?? ''));
        if ($holder === '' || !preg_match('/^\d{18}$/', $clabe)) {
            throw new DomainException('账户持有人必填，CLABE必须为18位数字');
        }
        if (mb_strlen($holder) > 120 || mb_strlen($rfc) > 20 || mb_strlen($bank) > 120) {
            throw new DomainException('收款资料长度无效');
        }
        $this->upsertProfile($influencerId, [
            'account_holder' => $holder,
            'clabe' => $clabe,
            'rfc' => $rfc,
            'bank_name' => $bank
        ]);
    }

    public function saveSampleAddress(int $influencerId, array $data): void
    {
        $fields = [
            'sample_recipient_name' => 'recipient_name',
            'sample_phone' => 'phone',
            'sample_street' => 'street',
            'sample_neighborhood' => 'neighborhood',
            'sample_city' => 'city',
            'sample_state' => 'state',
            'sample_postal_code' => 'postal_code',
            'sample_country' => 'country'
        ];
        $address = [];
        foreach ($fields as $column => $input) {
            $address[$column] = trim((string)($data[$input] ?? ''));
        }
        foreach (['sample_recipient_name', 'sample_phone', 'sample_street', 'sample_city', 'sample_state', 'sample_postal_code', 'sample_country'] as $required) {
            if ($address[$required] === '') {
                throw new DomainException('请完整填写收件人、电话和寄样地址');
            }
        }
        $maxLengths = [
            'sample_recipient_name' => 120,
            'sample_phone' => 40,
            'sample_street' => 255,
            'sample_neighborhood' => 120,
            'sample_city' => 120,
            'sample_state' => 120,
            'sample_postal_code' => 20,
            'sample_country' => 80
        ];
        foreach ($maxLengths as $field => $maxLength) {
            if (mb_strlen($address[$field]) > $maxLength) {
                throw new DomainException('寄样地址字段长度超出限制');
            }
        }
        $this->upsertProfile($influencerId, $address);
    }

    public function socialAccounts(int $influencerId): array
    {
        return Db::name('influencer_social_account')
            ->where('influencer_id', $influencerId)
            ->order('social_account_id asc')
            ->select()
            ->toArray();
    }

    public function addSocialAccount(int $influencerId, array $data): int
    {
        $account = $this->validateSocialAccount($data);
        return (int)Db::name('influencer_social_account')->insertGetId([
            'influencer_id' => $influencerId,
            'platform' => $account['platform'],
            'profile_url' => $account['profile_url'],
            'follower_count' => $account['follower_count'],
            'create_time' => date('Y-m-d H:i:s'),
            'update_time' => date('Y-m-d H:i:s')
        ]);
    }

    public function updateSocialAccount(int $influencerId, int $socialAccountId, array $data): bool
    {
        $account = $this->validateSocialAccount($data);
        $exists = Db::name('influencer_social_account')
            ->where('influencer_id', $influencerId)
            ->where('social_account_id', $socialAccountId)
            ->find();
        if (!$exists) {
            return false;
        }
        Db::name('influencer_social_account')
            ->where('influencer_id', $influencerId)
            ->where('social_account_id', $socialAccountId)
            ->update([
            'platform' => $account['platform'],
            'profile_url' => $account['profile_url'],
            'follower_count' => $account['follower_count'],
            'update_time' => date('Y-m-d H:i:s')
        ]);
        return true;
    }

    private function validateSocialAccount(array $data): array
    {
        $platform = trim((string)($data['platform'] ?? ''));
        $url = trim((string)($data['profile_url'] ?? ''));
        $followers = filter_var($data['follower_count'] ?? 0, FILTER_VALIDATE_INT);
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        if (
            !in_array($platform, self::PLATFORMS, true)
            || mb_strlen($url) > 500
            || !filter_var($url, FILTER_VALIDATE_URL)
            || !in_array($scheme, ['http', 'https'], true)
        ) {
            throw new DomainException('社媒平台或主页链接无效');
        }
        if ($followers === false || $followers < 0) {
            throw new DomainException('粉丝数量必须为非负整数');
        }
        return [
            'platform' => $platform,
            'profile_url' => $url,
            'follower_count' => $followers
        ];
    }

    public function deleteSocialAccount(int $influencerId, int $socialAccountId): bool
    {
        return Db::name('influencer_social_account')
            ->where('influencer_id', $influencerId)
            ->where('social_account_id', $socialAccountId)
            ->delete() > 0;
    }

    public function payoutProfile(int $influencerId, bool $includeSensitive = false): array
    {
        $profile = Db::name('influencer_profile')->where('influencer_id', $influencerId)->find() ?: [];
        $clabe = (string)($profile['clabe'] ?? '');
        $result = [
            'account_holder' => $profile['account_holder'] ?? '',
            'clabe_masked' => $clabe === '' ? '' : str_repeat('*', 14) . substr($clabe, -4),
            'rfc' => $profile['rfc'] ?? '',
            'bank_name' => $profile['bank_name'] ?? '',
            'configured' => $clabe !== '' && !empty($profile['account_holder'])
        ];
        if ($includeSensitive) {
            $result['clabe'] = $clabe;
        }
        return $result;
    }

    public function sampleAddress(int $influencerId): array
    {
        $profile = Db::name('influencer_profile')->where('influencer_id', $influencerId)->find() ?: [];
        return [
            'recipient_name' => $profile['sample_recipient_name'] ?? '',
            'phone' => $profile['sample_phone'] ?? '',
            'street' => $profile['sample_street'] ?? '',
            'neighborhood' => $profile['sample_neighborhood'] ?? '',
            'city' => $profile['sample_city'] ?? '',
            'state' => $profile['sample_state'] ?? '',
            'postal_code' => $profile['sample_postal_code'] ?? '',
            'country' => $profile['sample_country'] ?? '',
            'configured' => !empty($profile['sample_recipient_name']) && !empty($profile['sample_street'])
        ];
    }

    private function upsertProfile(int $influencerId, array $data): void
    {
        $exists = Db::name('influencer_profile')->where('influencer_id', $influencerId)->find();
        $data['update_time'] = date('Y-m-d H:i:s');
        if ($exists) {
            Db::name('influencer_profile')->where('influencer_id', $influencerId)->update($data);
            return;
        }
        $data['influencer_id'] = $influencerId;
        $data['create_time'] = $data['update_time'];
        Db::name('influencer_profile')->insert($data);
    }
}
