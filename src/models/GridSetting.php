<?php
/**
 * @author: Serge Mashkov
 * Date: 12/11/26
 * Project: yii2-grid
 */

namespace xpbl4\grid\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\Json;
use yii\web\Cookie;

/**
 * The grid column settings of a user: `['order' => [...], 'hidden' => [...]]` under the grid ID.
 *
 * They are stored in the table `{{%user_grid_setting}}` for a logged-in user when the table exists
 * (`yii migrate --migrationPath=@xpbl4/grid/migrations`), otherwise in a browser cookie.
 *
 * @property int $id
 * @property int $user_id
 * @property string $grid
 * @property string $settings JSON
 * @property int|null $updated_at
 */
class GridSetting extends ActiveRecord
{
	/**
	 * @var int the lifetime of the settings cookie, in seconds.
	 */
	public static $cookieExpire = 31536000;

	/**
	 * {@inheritdoc}
	 */
	public static function tableName()
	{
		return '{{%user_grid_setting}}';
	}

	/**
	 * {@inheritdoc}
	 */
	public function behaviors()
	{
		return [
			[
				'class' => TimestampBehavior::class,
				'createdAtAttribute' => false,
			],
		];
	}

	/**
	 * {@inheritdoc}
	 */
	public function rules()
	{
		return [
			[['user_id', 'grid', 'settings'], 'required'],
			['user_id', 'integer'],
			['grid', 'string', 'max' => 128],
			['settings', 'string'],
		];
	}

	/**
	 * @param string $grid the grid ID.
	 * @return array|null the settings of the current user.
	 */
	public static function findSettings($grid)
	{
		if (static::useTable()) {
			$model = static::findOne(['user_id' => Yii::$app->getUser()->getId(), 'grid' => $grid]);
			$value = $model !== null ? $model->settings : null;
		} else {
			$value = Yii::$app->getRequest()->getCookies()->getValue(static::cookieName($grid));
		}

		if (!is_string($value)) {
			return null;
		}
		try {
			$settings = Json::decode($value);
		} catch (\yii\base\InvalidArgumentException $e) {
			return null;
		}

		return is_array($settings) ? $settings : null;
	}

	/**
	 * @param string $grid the grid ID.
	 * @param array $settings
	 * @return bool whether the settings were saved.
	 */
	public static function saveSettings($grid, array $settings)
	{
		if (!static::useTable()) {
			Yii::$app->getResponse()->getCookies()->add(new Cookie([
				'name' => static::cookieName($grid),
				'value' => Json::encode($settings),
				'expire' => time() + static::$cookieExpire,
			]));

			return true;
		}

		$userId = Yii::$app->getUser()->getId();
		$model = static::findOne(['user_id' => $userId, 'grid' => $grid]) ?: new static(['user_id' => $userId, 'grid' => $grid]);
		$model->settings = Json::encode($settings);

		return $model->save();
	}

	/**
	 * Removes the settings: the grid shows its own columns.
	 * @param string $grid the grid ID.
	 * @return bool
	 */
	public static function removeSettings($grid)
	{
		if (!static::useTable()) {
			Yii::$app->getResponse()->getCookies()->remove(static::cookieName($grid));

			return true;
		}

		static::deleteAll(['user_id' => Yii::$app->getUser()->getId(), 'grid' => $grid]);

		return true;
	}

	/**
	 * @return bool whether the settings are stored in the table: a logged-in user and the table exists.
	 */
	protected static function useTable()
	{
		return Yii::$app->has('user') && !Yii::$app->getUser()->getIsGuest()
			&& static::getDb()->getTableSchema(static::tableName()) !== null;
	}

	/**
	 * @param string $grid
	 * @return string
	 */
	protected static function cookieName($grid)
	{
		return 'grid-settings-' . $grid;
	}
}
