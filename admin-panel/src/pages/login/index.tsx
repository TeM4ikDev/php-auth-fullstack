import { AuthPage, ThemedTitle } from "@refinedev/antd";
import { Logo, PROJECT_NAME } from "../../components/logo";

export const Login = () => {
  return (
    <AuthPage
      type="login"
      registerLink={false}
      forgotPasswordLink={false}
      wrapperProps={{ className: "login-screen" }}
      title={<ThemedTitle collapsed={false} text={PROJECT_NAME} icon={<Logo />} />}
    />
  );
};
