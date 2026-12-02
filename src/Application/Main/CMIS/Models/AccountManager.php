<?php

namespace Application\Main\CMIS\Models;

use Application\System\PasswordEncryption\Keygen;
use Application\System\PasswordEncryption\Sodium;
use F16inkin\ORB\Engine\Database\IConnector;
use F16inkin\ORB\Engine\Utilities\StringFormatter;
use Ramsey\Uuid\Uuid;

class AccountManager
{
    private \PDO $pdo;
    public function __construct(IConnector $connector){
        $this->pdo = $connector::connect();
    }

    /**
     * На вход будет даватсья от 1-го до нескольких записей с аккаунтами пользвоателей
     * @param array $accounts
     * @return void
     */
    public function create(array $accounts) : bool{
        $key = Keygen::get('configs/key');
        $query = ("INSERT INTO cmis_accounts (cmis_account_id, cmis_account_name, cmis_account_current_password, cmis_account_new_password, cmis_account_owner_real_name)
                   VALUES ");
        foreach ($accounts AS $account){
            $query .= '(';
            $accountPassword = StringFormatter::wrapInQuotes(Sodium::encryptPassword($account['cmisAccountCurrentPassword'], $key));
            $accountId= StringFormatter::wrapInQuotes(Uuid::uuid4()->toString());
            $accountName = StringFormatter::wrapInQuotes($account['cmisAccountName']);
            $accountOwnerRealName = StringFormatter::wrapInQuotes($account['cmisAccountOwnerRealName']);
            //$query .= "'".$accountId."', '".$accountName."', '".$accountPassword."', '','".$accountOwnerRealName."'";
            $query .= $accountId.', '.$accountName.', '.$accountPassword.", '', ".$accountOwnerRealName;
            $query .= '),';
        }
        $query = preg_replace('/,\s*$/', '', $query);
        $stmt = $this->pdo->prepare($query);
        if ($stmt->execute()){
            return true;
        }
        return false;

    }

    /**
     * Получить доступ к аккаунту по его Id
     * @param string $id
     * @return array
     */
    public function getById(string $id) : array{
        $query = ("SELECT * FROM cmis_accounts WHERE cmis_account_id = :id");
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            'id' => $id
        ]);
        return $stmt->fetchAll();

    }

    /**
     * Стандартный поиск по имени аккаунта
     * @param string $accountName
     * @return array
     */
    public function getByAccountName(string $accountName) : array {
        //Идентифициоруем пользователя
        $query = ("SELECT * FROM cmis_accounts WHERE cmis_account_name = :accountName");
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            'accountName' => $accountName
        ]);
        return $stmt->fetchAll();
    }

    /**
     * Получить все данные обо всех аккаунтах
     * @return array|false
     */
    public function readAll(){
        $query = ("SELECT * FROM cmis_accounts");
        $stmt = $this->pdo->prepare($query);
        $stmt->execute();
        $result = $stmt->fetchAll();
        if (!empty($stmt)){
            $key = Keygen::get('configs/key');
            $i = 0;
            foreach ($result AS $account){
                $accounts[$i]['cmisAccountId'] = $account['cmis_account_id'];
                $accounts[$i]['cmisAccountName'] = $account['cmis_account_name'];
                $accounts[$i]['cmisAccountCurrentPassword'] = Sodium::decryptPassword($account['cmis_account_current_password'], $key);
                $accounts[$i]['cmisAccountNewPassword'] = Sodium::decryptPassword($account['cmis_account_new_password'], $key);
                $accounts[$i]['cmisAccountOwnerRealName'] = $account['cmis_account_owner_real_name'];
                $i++;
            }
            return $accounts;
        }
        return $result;

    }

    /**
     * Обновляет учетные записи на основе массива с их ID
     */
    public function update(Account $account) : string{
        $key = Keygen::get('configs/key');
        $query = ("UPDATE cmis_accounts
                   SET cmis_account_name = :cmisAccountName,
                       cmis_account_current_password = :cmisAccountCurrentPassword,
                       cmis_account_new_password = :cmisAccountNewPassword,
                       cmis_account_owner_real_name = :cmisAccountOwnerRealName 
                   WHERE cmis_account_id = :cmisAccountId
                  ");
        $stmt = $this->pdo->prepare($query);
        $stmt->execute([
            'cmisAccountId' => $account->cmisAccountId,
            'cmisAccountName'=>$account->cmisAccountName,
            'cmisAccountCurrentPassword'=>Sodium::encryptPassword($account->cmisAccountCurrentPassword, $key),
            'cmisAccountNewPassword'=>Sodium::encryptPassword($account->cmisAccountNewPassword, $key),
            'cmisAccountOwnerRealName'=>$account->cmisAccountOwnerRealName
        ]);
        return $account->cmisAccountId;
    }

    /**
     * Удаляет от 1-го до нескольких аккаунтов из БД на основе их (его) ID
     */
    public function delete(string $accounts){
        $accounts = json_decode($accounts);
        $query = ("DELETE FROM cmis_accounts WHERE cmis_account_id IN");
        $query .= "(";
        foreach ($accounts->accountsIDs as $accountId){
            $query .= StringFormatter::wrapInQuotes($accountId)." ,";
        }
        $query =  mb_substr($query, 0, -1);
        $query .= ")";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute();
        return true;
    }


}