<?php
// +----------------------------------------------------------------------
// | TOPThink [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2010 http://topthink.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
// | Author: 季悠然 <youranreus@qq.com> <https://mitsuha.space>
// +----------------------------------------------------------------------
// | SafeHouseSDK.class.php 2025-08-02
// +----------------------------------------------------------------------

class SafeHouseSDK extends ThinkOauth
{
    /**
     * 获取requestCode的api接口
     * @var string
     */
    protected $GetRequestCodeURL = 'https://h.exia.xyz/oauth/authorize';

    /**
     * 获取access_token的api接口
     * @var string
     */
    protected $GetAccessTokenURL = 'https://h.exia.xyz/oauth/token';

    /**
     * API根路径
     * @var string
     */
    protected $ApiBase = 'https://h.exia.xyz';

    /**
     * 组装接口调用参数 并调用接口
     * @param  string $api    SafeHouse API
     * @param  string $param  调用API的额外参数
     * @param  string $method HTTP请求方法 默认为GET
     * @return json
     */
    public function call($api, $param = '', $method = 'GET', $multi = false)
    {
        /* SafeHouse 调用公共参数 */
        $params = array();
        $header = array(
            "Authorization: Bearer {$this->Token['access_token']}",
            "User-Agent: typecho",
            "Content-Type: application/json"
        );

        $data = $this->http($this->url($api), $this->param($params, $param), $method, $header);
        $result = json_decode($data, true);
        
        // 处理SafeHouse的响应格式 {code: 0, msg: "string", data: {...}}
        if (isset($result['code']) && $result['code'] == 0 && isset($result['data'])) {
            return $result['data'];
        } else {
            throw new Exception('SafeHouse API调用失败：' . ($result['msg'] ?? '未知错误'));
        }
    }
    
    /**
     * 解析access_token方法请求后的返回值
     * @param string $result 获取access_token的方法的返回值
     */
    protected function parseToken($result, $extend)
    {
        $data = json_decode($result, true);
        
        // 处理SafeHouse的响应格式
        if (isset($data['code']) && $data['code'] == 0 && isset($data['data'])) {
            $tokenData = $data['data'];
            if ($tokenData['access_token'] && $tokenData['token_type']) {
                $this->Token = $tokenData;
                $tokenData['openid'] = $this->openid();
                return $tokenData;
            }
        }
        
        throw new Exception("获取 SafeHouse ACCESS_TOKEN出错：" . ($data['msg'] ?? '未知错误'));
    }
    
    /**
     * SafeHouse特殊的授权请求方法 (POST JSON)
     * @param string $state 状态参数
     * @return array 授权响应
     */
    public function requestAuthorization($state = '')
    {
        $config = ThirdLogin_Plugin::options('safe_house');
        $callback = $config['callback'] ?? '';
        
        $data = array(
            'client_id' => $this->AppKey,
            'redirect_uri' => $callback,
            'state' => $state
        );
        
        $header = array(
            'Content-Type: application/json'
        );
        
        $result = $this->http($this->GetRequestCodeURL, json_encode($data), 'POST', $header);
        $response = json_decode($result, true);
        
        if (isset($response['code']) && $response['code'] == 0 && isset($response['data'])) {
            return $response['data'];
        } else {
            throw new Exception('SafeHouse授权请求失败：' . ($response['msg'] ?? '未知错误'));
        }
    }
    
    /**
     * 获取当前授权应用的openid
     * @return string
     */
    public function openid()
    {
        if (isset($this->Token['openid'])) {
            return $this->Token['openid'];
        }
        
        $data = $this->call('/oauth/user');
        if (!empty($data['id'])) {
            return $data['id'];
        } else {
            throw new Exception('没有获取到 SafeHouse 用户ID！');
        }
    }
}
