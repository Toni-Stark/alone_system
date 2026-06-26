<?php

namespace app\modules\home\controllers\rbac;

use app\common\helpers\rbac\TreeHelper;
use app\common\models\applog\AppAccessLog;
use app\common\models\rbac\Department;
use app\common\models\rbac\Role;
use app\common\models\rbac\Staff;
use app\common\models\rbac\StaffRole;
use app\common\services\auth\StaffOauthBindService;
use app\common\services\menu\AppMenuService;
use app\common\services\rbac\RbacDefaults;
use app\common\services\rbac\RbacService;
use Throwable;
use Yii;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class StaffController extends BaseController
{
    protected function verbs(): array
    {
        return array_merge(parent::verbs(), [
            'index'          => ['GET'],
            'create'         => ['GET', 'POST'],
            'update'         => ['GET', 'POST'],
            'status'         => ['POST'],
            'reset-password' => ['POST'],
            'data'           => ['GET'],
            'save'           => ['POST'],
        ]);
    }

    public function actionIndex()
    {
        $request = Yii::$app->request;
        $filters = [
            'keyword' => trim((string)$request->get('keyword', '')),
            'dept_id' => (int)$request->get('dept_id', 0),
            'status' => $request->get('status', ''),
        ];

        $query = $this->staffQuery()
            ->alias('s')
            ->with(['department', 'superior'])
            ->orderBy(['s.uid' => SORT_ASC]);

        if ($filters['keyword'] !== '') {
            $query->andWhere([
                'or',
                ['like', 's.nickname', $filters['keyword']],
                ['like', 's.mobile', $filters['keyword']],
            ]);
        }

        if ($filters['dept_id'] > 0) {
            $query->andWhere(['s.dept_id' => $filters['dept_id']]);
        }

        if ($filters['status'] !== '' && in_array((int)$filters['status'], [RbacDefaults::STATUS_ACTIVE, RbacDefaults::STATUS_INACTIVE], true)) {
            $query->andWhere(['s.status' => (int)$filters['status']]);
        }

        $staffList = $query->all();
        $staffIds = $this->staffIds($staffList);
        $roleNames = $this->roleNamesByStaff($staffIds);
        $wechatBindMap = (new StaffOauthBindService())->getWechatOpenBindMap(
            $staffIds,
            RbacDefaults::DEFAULT_MERCHANT_ID
        );

        return $this->render('index', [
            'staffList' => $staffList,
            'filters' => $filters,
            'departmentOptions' => $this->departmentOptions(true),
            'statusOptions' => ['' => 'All Status'] + RbacDefaults::statusMap(),
            'roleNames' => $roleNames,
            'wechatBindMap' => $wechatBindMap,
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
            'rbacUrl' => fn($route, array $params = [], $scheme = false): string => $this->rbacUrl($route, $params, $scheme),
        ]);
    }

    public function actionCreate()
    {
        $model = new Staff([
            'merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
            'type' => Staff::TYPE_NORMAL,
            'status' => RbacDefaults::STATUS_ACTIVE,
            'dept_id' => (int)Yii::$app->request->get('dept_id', 0),
        ]);
        $model->setAuthorizedAppIds($this->defaultAuthorizedAppIds());
        $roleIds = [];

        if ($this->loadStaffForm($model, $roleIds) && $this->saveStaff($model, $roleIds)) {
            $this->flashSuccess('员工已新增。');

            return $this->redirectToRbac('index');
        }

        return $this->renderForm($model, $roleIds);
    }

    public function actionUpdate($id)
    {
        $model = $this->findModel((int)$id);
        $roleIds = (new RbacService())->getRoleIdsByStaffId((int)$model->uid);

        if ($this->loadStaffForm($model, $roleIds) && $this->saveStaff($model, $roleIds)) {
            $this->flashSuccess('员工已更新。');

            return $this->redirectToRbac('index');
        }

        return $this->renderForm($model, $roleIds);
    }

    public function actionStatus($id)
    {
        $model = $this->findModel((int)$id);
        $targetStatus = (int)Yii::$app->request->post('status', RbacDefaults::STATUS_ACTIVE);

        if (!in_array($targetStatus, [RbacDefaults::STATUS_ACTIVE, RbacDefaults::STATUS_INACTIVE], true)) {
            $this->flashFailure('员工状态参数无效。');

            return $this->redirectToRbac('index');
        }

        $model->status = $targetStatus;
        if ($model->save(false, ['status'])) {
            $this->flashSuccess($targetStatus === RbacDefaults::STATUS_ACTIVE ? '员工已启用。' : '员工已禁用。');
        } else {
            $this->flashFailure('员工状态保存失败。');
        }

        return $this->redirectToRbac('index');
    }

    public function actionData(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $id = (int)Yii::$app->request->get('id', 0);

        if ($id > 0) {
            $model   = $this->findModel($id);
            $roleIds = (new RbacService())->getRoleIdsByStaffId($id);
        } else {
            $model = new Staff([
                'merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'type'        => Staff::TYPE_NORMAL,
                'status'      => RbacDefaults::STATUS_ACTIVE,
            ]);
            $model->setAuthorizedAppIds($this->defaultAuthorizedAppIds());
            $roleIds = [];
        }

        $deptOpts = [];
        foreach ($this->departmentOptions(false) as $v => $l) {
            $deptOpts[] = ['value' => (string)$v, 'label' => (string)$l];
        }
        $superiorOpts = [];
        foreach ($this->superiorOptions($model) as $v => $l) {
            $superiorOpts[] = ['value' => (int)$v, 'label' => (string)$l];
        }
        $appOpts = [];
        foreach ($this->applicationOptions() as $v => $l) {
            $appOpts[] = ['value' => (int)$v, 'label' => (string)$l];
        }

        return [
            'success' => true,
            'options' => [
                'departments' => $deptOpts,
                'superiors'   => $superiorOpts,
                'applications'=> $appOpts,
                'roles'       => array_values($this->roleOptions()),
            ],
            'staff' => [
                'uid'         => $id > 0 ? (int)$model->uid : 0,
                'nickname'    => (string)($model->nickname ?? ''),
                'mobile'      => (string)($model->mobile ?? ''),
                'login_name'  => (string)($model->login_name ?? ''),
                'email'       => (string)($model->email ?? ''),
                'sex'         => (int)($model->sex ?? Staff::SEX_UNKNOWN),
                'dept_id'     => (int)($model->dept_id ?? 0),
                'superior_id' => (int)($model->superior_id ?? 0),
                'status'      => (int)($model->status ?? RbacDefaults::STATUS_ACTIVE),
                'app_ids'     => array_map('intval', $model->getAuthorizedAppIds()),
                'role_ids'    => array_map('intval', $roleIds),
            ],
        ];
    }

    public function actionSave(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $id = (int)Yii::$app->request->post('id', 0);

        if ($id > 0) {
            $model = $this->findModel($id);
        } else {
            $model = new Staff([
                'merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'type'        => Staff::TYPE_NORMAL,
                'status'      => RbacDefaults::STATUS_ACTIVE,
            ]);
            $model->setAuthorizedAppIds($this->defaultAuthorizedAppIds());
        }

        $model->nickname   = trim((string)Yii::$app->request->post('nickname', ''));
        $model->mobile     = trim((string)Yii::$app->request->post('mobile', ''));
        $model->login_name = trim((string)Yii::$app->request->post('login_name', ''));
        $model->email      = trim((string)Yii::$app->request->post('email', ''));
        $model->sex        = (int)Yii::$app->request->post('sex', Staff::SEX_UNKNOWN);
        $model->dept_id    = (int)Yii::$app->request->post('dept_id', 0);
        $model->superior_id = (int)Yii::$app->request->post('superior_id', 0);

        $password = (string)Yii::$app->request->post('password', '');
        if ($password !== '') {
            $model->password = $password;
        }

        $appIds = $this->normalizeAuthorizedAppIds((array)Yii::$app->request->post('app_ids', []));
        $model->setAuthorizedAppIds($appIds);
        $roleIds = $this->normalizeIds((array)Yii::$app->request->post('role_ids', []));

        if (!$this->saveStaff($model, $roleIds)) {
            $errors = [];
            foreach ($model->getErrors() as $msgs) {
                foreach ((array)$msgs as $msg) {
                    $errors[] = $msg;
                }
            }
            return $this->jsonFailure(implode('；', $errors) ?: '保存失败');
        }

        return $this->jsonSuccess($id > 0 ? '员工已更新。' : '员工已新增。');
    }

    public function actionResetPassword($id)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $targetId = (int)$id;
        $operatorId = $this->currentOperatorId();
        if ($operatorId === $targetId) {
            Yii::$app->response->statusCode = 422;
            $this->flashFailure('不能重置自己的密码。');

            return [
                'success' => false,
                'message' => '不能重置自己的密码。',
            ];
        }

        $model = $this->findModel($targetId);
        $password = $this->generateResetPassword();
        $createdTime = date('Y-m-d H:i:s');

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $model->setPassword($password);
            if (!$model->save(false, ['login_pwd', 'login_salt'])) {
                $transaction->rollBack();
                Yii::$app->response->statusCode = 500;

                return [
                    'success' => false,
                    'message' => '员工密码保存失败。',
                ];
            }

            if (!$this->writeResetPasswordAccessLog($operatorId, $model, $createdTime)) {
                $transaction->rollBack();
                Yii::$app->response->statusCode = 500;

                return [
                    'success' => false,
                    'message' => '重置密码审计日志写入失败。',
                ];
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();
            Yii::$app->response->statusCode = 500;

            return [
                'success' => false,
                'message' => '员工密码重置失败。',
            ];
        }

        return [
            'success' => true,
            'password' => $password,
        ];
    }

    private function renderForm(Staff $model, array $roleIds)
    {
        return $this->render('form', [
            'model' => $model,
            'roleIds' => $roleIds,
            'departmentOptions' => $this->departmentOptions(false),
            'applicationOptions' => $this->applicationOptions(),
            'roleOptions' => $this->roleOptions(),
            'superiorOptions' => $this->superiorOptions($model),
            'sexOptions' => [
                Staff::SEX_UNKNOWN => '未知',
                Staff::SEX_MALE => '男',
                Staff::SEX_FEMALE => '女',
            ],
            'rbacRoute' => fn($route, array $params = []): array => $this->rbacRoute($route, $params),
        ]);
    }

    private function findModel(int $id): Staff
    {
        $model = $this->staffQuery()
            ->andWhere(['uid' => $id])
            ->one();

        if ($model === null) {
            throw new NotFoundHttpException('员工不存在。');
        }

        return $model;
    }

    private function staffQuery()
    {
        return Staff::find()
            ->andWhere([
                'merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
            ]);
    }

    private function loadStaffForm(Staff $model, array &$roleIds): bool
    {
        $data = Yii::$app->request->post($model->formName());
        if (!is_array($data)) {
            return false;
        }

        $model->nickname = $data['nickname'] ?? $model->nickname;
        $model->mobile = $data['mobile'] ?? $model->mobile;
        $model->email = $data['email'] ?? $model->email;
        $model->sex = (int)($data['sex'] ?? $model->sex);
        $model->login_name = $data['login_name'] ?? $model->login_name;
        $model->dept_id = (int)($data['dept_id'] ?? $model->dept_id);
        $model->superior_id = (int)($data['superior_id'] ?? $model->superior_id);
        $model->password = (string)($data['password'] ?? '');
        $model->setAuthorizedAppIds($this->normalizeAuthorizedAppIds((array)($data['app_ids'] ?? [])));
        $roleIds = $this->normalizeIds((array)Yii::$app->request->post('role_id', []));

        return true;
    }

    private function saveStaff(Staff $model, array $roleIds): bool
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            if (!$model->save()) {
                $transaction->rollBack();

                return false;
            }

            $result = (new RbacService())->bindStaffRole((int)$model->uid, $roleIds);
            if (empty($result['success'])) {
                $model->addError('role_id', (string)($result['message'] ?? '员工岗位绑定失败。'));
                $transaction->rollBack();

                return false;
            }

            $transaction->commit();

            return true;
        } catch (Throwable $e) {
            $transaction->rollBack();
            $model->addError('nickname', $e->getMessage());

            return false;
        }
    }

    private function departmentOptions(bool $withAll): array
    {
        $rows = Department::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
            ->orderBy(['pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();

        $options = $withAll ? [0 => 'All Departments'] : ['' => 'Select Department'];
        $this->appendDepartmentOptions(TreeHelper::buildDepartmentTree($rows), $options);

        return $options;
    }

    private function appendDepartmentOptions(array $nodes, array &$options, int $level = 0): void
    {
        foreach ($nodes as $node) {
            $options[(int)$node['id']] = str_repeat('— ', $level) . (string)$node['name'];
            $this->appendDepartmentOptions($node['children'] ?? [], $options, $level + 1);
        }
    }

    private function roleOptions(): array
    {
        $roles = Role::findActive(RbacDefaults::DEFAULT_MERCHANT_ID, RbacDefaults::DEFAULT_APP_ID)
            ->orderBy(['dept_id' => SORT_ASC, 'pid' => SORT_ASC, 'id' => SORT_ASC])
            ->asArray()
            ->all();
        $departmentMap = $this->departmentMap();

        $options = [];
        foreach ($roles as $role) {
            $departmentName = $departmentMap[(int)$role['dept_id']] ?? '未分配部门';
            $options[(int)$role['id']] = [
                'id' => (int)$role['id'],
                'dept_id' => (int)$role['dept_id'],
                'label' => $departmentName . ' / ' . (string)$role['name'],
            ];
        }

        return $options;
    }

    private function applicationOptions(): array
    {
        $options = [];
        foreach (AppMenuService::applications() as $appId => $config) {
            $label = trim((string)($config['label'] ?? ''));
            if ($label === '') {
                $label = trim((string)($config['brand'] ?? ''));
            }
            if ($label === '') {
                $label = trim((string)($config['module'] ?? ''));
            }

            $options[$appId] = $label === '' ? '应用 #' . $appId : $label;
        }

        if ($options === []) {
            $options[RbacDefaults::DEFAULT_APP_ID] = '当前 RBAC 应用';
        }

        ksort($options);

        return $options;
    }

    private function defaultAuthorizedAppIds(): array
    {
        $applicationIds = array_map('intval', array_keys($this->applicationOptions()));
        if (in_array(RbacDefaults::DEFAULT_APP_ID, $applicationIds, true)) {
            return [RbacDefaults::DEFAULT_APP_ID];
        }

        return $applicationIds === [] ? [RbacDefaults::DEFAULT_APP_ID] : [(int)$applicationIds[0]];
    }

    private function normalizeAuthorizedAppIds(array $appIds): array
    {
        $allowed = array_fill_keys(array_map('intval', array_keys($this->applicationOptions())), true);
        $normalized = [];
        foreach ($this->normalizeIds($appIds) as $appId) {
            if (isset($allowed[$appId])) {
                $normalized[$appId] = $appId;
            }
        }

        return $normalized === [] ? $this->defaultAuthorizedAppIds() : array_values($normalized);
    }

    private function superiorOptions(Staff $model): array
    {
        $options = [0 => '无直属上级'];
        $staffList = Staff::findActive(RbacDefaults::DEFAULT_MERCHANT_ID)
            ->orderBy(['dept_id' => SORT_ASC, 'uid' => SORT_ASC])
            ->all();

        foreach ($staffList as $staff) {
            $staffId = (int)$staff->uid;
            if (!$model->isNewRecord && ($staffId === (int)$model->uid || $model->isDescendantId($staffId))) {
                continue;
            }

            $options[$staffId] = sprintf('%s / %s', (string)$staff->nickname, (string)$staff->mobile);
        }

        return $options;
    }

    private function roleNamesByStaff(array $staffIds): array
    {
        if ($staffIds === []) {
            return [];
        }

        $rows = StaffRole::find()
            ->alias('sr')
            ->select(['sr.staff_id', 'r.name'])
            ->innerJoin(['r' => Role::tableName()], 'r.id = sr.role_id')
            ->andWhere([
                'sr.staff_id' => $staffIds,
                'sr.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'sr.status' => RbacDefaults::STATUS_ACTIVE,
                'r.merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'r.app_id' => RbacDefaults::DEFAULT_APP_ID,
                'r.status' => RbacDefaults::STATUS_ACTIVE,
            ])
            ->orderBy(['sr.staff_id' => SORT_ASC, 'r.id' => SORT_ASC])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['staff_id']][] = (string)$row['name'];
        }

        return $map;
    }

    private function staffIds(array $staffList): array
    {
        $ids = [];
        foreach ($staffList as $staff) {
            $ids[] = (int)$staff->uid;
        }

        return $ids;
    }

    private function departmentMap(): array
    {
        $rows = Department::find()
            ->select(['id', 'name'])
            ->andWhere([
                'merchant_id' => RbacDefaults::DEFAULT_MERCHANT_ID,
                'app_id' => RbacDefaults::DEFAULT_APP_ID,
            ])
            ->asArray()
            ->all();

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['id']] = (string)$row['name'];
        }

        return $map;
    }

    private function normalizeIds(array $ids): array
    {
        $normalized = [];
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $normalized[$id] = $id;
            }
        }

        return array_values($normalized);
    }

    private function currentOperatorId(): int
    {
        if (Yii::$app->has('user', true) && Yii::$app->user->id !== null) {
            return (int)Yii::$app->user->id;
        }

        if (Yii::$app->has('staffAuth')) {
            $identity = Yii::$app->staffAuth->getIdentity();
            if ($identity !== null && isset($identity->uid)) {
                return (int)$identity->uid;
            }
        }

        return 0;
    }

    private function generateResetPassword(): string
    {
        $letters = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $digits = '23456789';
        $pool = $letters . $digits;
        $chars = [
            $letters[random_int(0, strlen($letters) - 1)],
            $digits[random_int(0, strlen($digits) - 1)],
        ];

        while (count($chars) < 8) {
            $chars[] = $pool[random_int(0, strlen($pool) - 1)];
        }

        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    private function writeResetPasswordAccessLog(int $operatorId, Staff $target, string $createdTime): bool
    {
        // Audit record for app_access_log: operator uid is staff_id; target staff id stays in note.
        $identity = Yii::$app->has('staffAuth') ? Yii::$app->staffAuth->getIdentity() : null;
        $request = Yii::$app->request;
        $log = new AppAccessLog();
        $log->merchant_id = RbacDefaults::DEFAULT_MERCHANT_ID;
        $log->app_id = isset($identity->current_app_id) ? (int)$identity->current_app_id : RbacDefaults::DEFAULT_APP_ID;
        $log->staff_id = $operatorId;
        $log->staff_name = $identity !== null && method_exists($identity, 'displayName') ? $identity->displayName() : '';
        $log->referer_url = (string)$request->getReferrer();
        $log->target_url = (string)$request->url;
        $log->query_params = json_encode(['target_staff_id' => (int)$target->uid], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        $log->ua = (string)$request->getUserAgent();
        $log->ip = (string)$request->userIP;
        $log->ip_desc = '';
        $log->note = json_encode([
            'action' => 'reset_password',
            'operator_uid' => $operatorId,
            'target_staff_id' => (int)$target->uid,
            'timestamp' => strtotime($createdTime),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '';
        $log->created_time = $createdTime;

        return (bool)$log->save(false);
    }
}
